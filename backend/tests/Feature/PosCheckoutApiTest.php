<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Price;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\TaxSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PosCheckoutApiTest extends TestCase
{
    use RefreshDatabase;

    private int $priceStationId;

    public function test_checkout_requires_authentication_and_station(): void
    {
        $this->postJson('/api/pos/checkout', [])->assertUnauthorized();
        Sanctum::actingAs(User::factory()->endUser()->create(['station_id' => null]));
        $this->postJson('/api/pos/checkout', $this->payload())->assertConflict()
            ->assertJsonPath('message', 'This account is not assigned to a station.');
    }

    public function test_request_structure_and_cash_payment_are_validated(): void
    {
        [$user] = $this->context();
        Sanctum::actingAs($user);
        $this->postJson('/api/pos/checkout', ['items' => [], 'paymentMethod' => 'card', 'cashReceived' => '-1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['items', 'paymentMethod', 'cashReceived']);
        $this->postJson('/api/pos/checkout', ['items' => [['itemId' => 999, 'quantity' => '0.00']], 'paymentMethod' => 'cash', 'cashReceived' => '10.00'])
            ->assertUnprocessable()->assertJsonValidationErrors(['items.0.quantity']);
        $this->postJson('/api/pos/checkout', $this->payload(999))
            ->assertUnprocessable()->assertJsonValidationErrors(['items']);
    }

    public function test_duplicate_items_and_excessive_precision_are_rejected(): void
    {
        [$user, , $item] = $this->context();
        Sanctum::actingAs($user);
        $this->postJson('/api/pos/checkout', [
            'items' => [['itemId' => $item->id, 'quantity' => '1.125'], ['itemId' => $item->id, 'quantity' => '1.00']],
            'paymentMethod' => 'cash', 'cashReceived' => '100.00',
        ])->assertUnprocessable()->assertJsonValidationErrors(['items.0.quantity', 'items.1.itemId']);
    }

    public function test_item_must_belong_to_authenticated_users_station(): void
    {
        [$user, $station] = $this->context();
        $other = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $item = $this->item('OTHER', 'Other Item');
        StationItem::query()->create(['station_id' => $other->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        Sanctum::actingAs($user);

        $this->postJson('/api/pos/checkout', $this->payload($item->id) + ['station_id' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseMissing('orders', ['station_id' => $station->id]);
    }

    public function test_insufficient_stock_and_cash_leave_database_unchanged(): void
    {
        [$user, , $item, $stock] = $this->context();
        Sanctum::actingAs($user);
        $this->postJson('/api/pos/checkout', $this->payload($item->id, '6.00', '500.00'))
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson('/api/pos/checkout', $this->payload($item->id, '2.00', '10.00'))
            ->assertUnprocessable()->assertJsonValidationErrors('cashReceived');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame('5.00', $stock->fresh()->quantity);
    }

    public function test_checkout_uses_authoritative_values_and_deducts_only_station_stock(): void
    {
        [$user, $station, $item, $stock] = $this->context();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/pos/checkout', $this->payload($item->id, '1.50', '100.00') + [
            'station_id' => 999, 'cashier_id' => 999, 'totalAmount' => '0.01', 'changeAmount' => '99.99',
            'items' => [['itemId' => $item->id, 'quantity' => '1.50', 'expectedUnitPrice' => '25.00', 'unitPrice' => '0.01', 'subtotal' => '0.01']],
        ])->assertCreated()->assertJsonPath('message', 'Payment completed successfully.')
            ->assertJsonPath('order.station.id', $station->id)
            ->assertJsonPath('order.cashier.id', $user->id)
            ->assertJsonPath('order.paymentMethod', 'cash')
            ->assertJsonPath('order.totalAmount', '37.50')
            ->assertJsonPath('order.cashReceived', '100.00')
            ->assertJsonPath('order.changeAmount', '62.50')
            ->assertJsonPath('order.items.0.itemCode', 'ITM-001')
            ->assertJsonPath('order.items.0.itemName', 'TEST ITEM')
            ->assertJsonPath('order.items.0.unit', 'PACK')
            ->assertJsonPath('order.items.0.quantity', '1.50')
            ->assertJsonPath('order.items.0.unitPrice', '25.00')
            ->assertJsonPath('order.items.0.subtotal', '37.50');

        $order = Order::query()->firstOrFail();
        $this->assertMatchesRegularExpression('/^ORD\d{14}$/', $order->order_number);
        $this->assertNotNull($order->ordered_at);
        $this->assertSame('3.50', $stock->fresh()->quantity);
        $response->assertJsonMissingPath('order.cashier.password')->assertJsonMissingPath('order.cashier.remember_token');
    }

    public function test_item_name_backfill_preserves_identity_and_existing_checkout_snapshots(): void
    {
        [$user, $station, $item, $stock] = $this->context();
        Sanctum::actingAs($user);
        DB::table('items')->where('id', $item->id)->update(['name' => 'Apple Cider 8oz', 'item_code' => 'legacy-code']);
        $first = $this->postJson('/api/pos/checkout', $this->payload($item->id))
            ->assertCreated()->assertJsonPath('order.items.0.itemName', 'Apple Cider 8oz')->json('order.id');
        $duplicate = Item::query()->create(['item_code' => 'duplicate', 'name' => 'APPLE CIDER 8OZ', 'units_backup' => 'bottle', 'unit' => 'bottle']);
        $second = Item::query()->create(['item_code' => 'chicken', 'name' => 'Fried Chicken', 'units_backup' => 'pc', 'unit' => 'pc']);
        DB::table('items')->where('id', $second->id)->update(['name' => 'fried chicken', 'item_code' => 'chicken']);
        $third = Item::query()->create(['item_code' => 'adobo', 'name' => 'PORK ADOBO', 'units_backup' => 'pc', 'unit' => 'pc']);
        $ids = Item::query()->orderBy('id')->pluck('id')->all();
        $beforeStock = $stock->fresh()->quantity;
        $beforePrice = $item->activePriceAmountForStation($station->id);
        $beforeUpdatedAt = $item->fresh()->getRawOriginal('updated_at');

        $this->artisan('items:normalize')->assertSuccessful();
        $this->artisan('items:normalize')->assertSuccessful();

        $this->assertSame($ids, Item::query()->orderBy('id')->pluck('id')->all());
        $this->assertSame('APPLE CIDER 8OZ', $item->fresh()->name);
        $this->assertSame('LEGACY-CODE', $item->fresh()->item_code);
        $this->assertSame('APPLE CIDER 8OZ', $duplicate->fresh()->name);
        $this->assertSame('FRIED CHICKEN', $second->fresh()->name);
        $this->assertSame('CHICKEN', $second->fresh()->item_code);
        $this->assertSame('PORK ADOBO', $third->fresh()->name);
        $this->assertSame($beforeUpdatedAt, $item->fresh()->getRawOriginal('updated_at'));
        $this->assertSame($beforeStock, $stock->fresh()->quantity);
        $this->assertSame($beforePrice, $item->activePriceAmountForStation($station->id));
        $this->assertDatabaseHas('order_items', ['order_id' => $first, 'item_name' => 'Apple Cider 8oz', 'item_code' => 'legacy-code']);

        $this->postJson('/api/pos/checkout', $this->payload($item->id))
            ->assertCreated()->assertJsonPath('order.items.0.itemName', 'APPLE CIDER 8OZ');
    }

    public function test_exact_cash_and_exact_remaining_stock_are_accepted(): void
    {
        [$user, , $item, $stock] = $this->context();
        Sanctum::actingAs($user);
        $this->postJson('/api/pos/checkout', $this->payload($item->id, '5.00', '125.00'))
            ->assertCreated()->assertJsonPath('order.changeAmount', '0.00');
        $this->assertSame('0.00', $stock->fresh()->quantity);
    }

    public function test_non_vat_cash_checkout_snapshots_exempt_sales_without_adding_vat(): void
    {
        [$user, $station, $item] = $this->context();
        $item->prices()->update(['amount' => '45.00']);
        $second = $this->item('RICE', 'Rice Plain', '15.00');
        StationItem::query()->create(['station_id' => $station->id, 'item_id' => $second->id, 'quantity' => '5.00']);
        TaxSetting::query()->findOrFail(1)->update(['vat_rate' => '15.00']);
        Sanctum::actingAs($user);

        $this->postJson('/api/pos/checkout', [
            'items' => [
                ['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '45.00'],
                ['itemId' => $second->id, 'quantity' => '1.00', 'expectedUnitPrice' => '15.00'],
            ],
            'paymentMethod' => 'cash', 'cashReceived' => '100.00',
        ])->assertCreated()
            ->assertJsonPath('order.subtotalAmount', '60.00')
            ->assertJsonPath('order.totalAmount', '60.00')
            ->assertJsonPath('order.taxStatusSnapshot', 'NON_VAT')
            ->assertJsonPath('order.vatRateSnapshot', null)
            ->assertJsonPath('order.vatExemptSales', '60.00')
            ->assertJsonPath('order.cashReceived', '100.00')
            ->assertJsonPath('order.changeAmount', '40.00');

        $this->assertDatabaseHas('orders', ['tax_status_snapshot' => 'NON_VAT', 'vat_rate_snapshot' => null, 'vat_exempt_sales' => '60.00', 'total_amount' => '60.00']);
    }

    public function test_credit_checkout_uses_same_stock_and_price_path_and_appears_in_monitoring(): void
    {
        [$user, , $item, $stock] = $this->context();
        $customer = Customer::query()->create(['name' => 'Maria Cruz', 'address' => 'Maramag']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/pos/checkout', [
            'items' => [['itemId' => $item->id, 'quantity' => '1.50', 'expectedUnitPrice' => '25.00']],
            'paymentMethod' => 'credit', 'customerId' => $customer->id,
        ])->assertCreated()->assertJsonPath('order.paymentMethod', 'credit')
            ->assertJsonPath('order.customer.name', 'Maria Cruz')
            ->assertJsonPath('order.totalAmount', '37.50')
            ->assertJsonPath('order.cashReceived', null)
            ->assertJsonPath('order.changeAmount', null)
            ->assertJsonPath('order.taxStatusSnapshot', 'NON_VAT')
            ->assertJsonPath('order.vatRateSnapshot', null)
            ->assertJsonPath('order.vatExemptSales', '37.50')
            ->assertJsonPath('order.items.0.subtotal', '37.50');
        $this->assertSame($customer->id, Order::query()->firstOrFail()->customer_id);
        $this->assertSame('3.50', $stock->fresh()->quantity);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'SALE', 'quantity_change' => '-1.50']);
        $this->assertSame(1, InventoryMovement::query()->count());
        $this->assertMatchesRegularExpression('/^ORD\d{14}$/', $response->json('order.orderNumber'));

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/credit-monitoring')->assertOk()->assertJsonPath('data.0.customer.name', 'Maria Cruz')
            ->assertJsonPath('data.0.totalAmount', '37.50')
            ->assertJsonPath('data.0.ageDays', 0);
    }

    public function test_credit_requires_existing_customer_and_leaves_inventory_unchanged_on_failure(): void
    {
        [$user, , $item, $stock] = $this->context();
        Sanctum::actingAs($user);
        $base = ['items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '25.00']], 'paymentMethod' => 'credit'];
        $this->postJson('/api/pos/checkout', $base)->assertUnprocessable()->assertJsonValidationErrors('customerId');
        $this->postJson('/api/pos/checkout', $base + ['customerId' => 999])->assertUnprocessable()->assertJsonValidationErrors('customerId');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertSame('5.00', $stock->fresh()->quantity);
    }

    public function test_cash_still_requires_cash_received_and_allows_walk_in(): void
    {
        [$user, , $item] = $this->context();
        Sanctum::actingAs($user);
        $base = ['items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '25.00']], 'paymentMethod' => 'cash'];
        $this->postJson('/api/pos/checkout', $base)->assertUnprocessable()->assertJsonValidationErrors('cashReceived');
        $this->postJson('/api/pos/checkout', $base + ['cashReceived' => '30.00'])
            ->assertCreated()->assertJsonPath('order.customer', null)->assertJsonPath('order.changeAmount', '5.00');
    }

    public function test_credit_order_item_failure_rolls_back_everything(): void
    {
        [$user, , $item, $stock] = $this->context();
        $customer = Customer::query()->create(['name' => 'Maria Cruz', 'address' => 'Maramag']);
        Sanctum::actingAs($user);
        Event::listen('eloquent.creating: '.OrderItem::class, fn () => throw new \RuntimeException('Forced item failure'));
        try {
            $this->withoutExceptionHandling()->postJson('/api/pos/checkout', [
                'items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '25.00']],
                'paymentMethod' => 'credit', 'customerId' => $customer->id,
            ]);
            $this->fail('Expected the forced order item failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Forced item failure', $exception->getMessage());
        } finally {
            Event::forget('eloquent.creating: '.OrderItem::class);
        }
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertSame('5.00', $stock->fresh()->quantity);
    }

    public function test_credit_rejects_insufficient_stock_and_changed_price_without_writes(): void
    {
        [$user, , $item, $stock] = $this->context();
        $customer = Customer::query()->create(['name' => 'Maria Cruz', 'address' => 'Maramag']);
        Sanctum::actingAs($user);
        $base = ['items' => [['itemId' => $item->id, 'quantity' => '6.00', 'expectedUnitPrice' => '25.00']], 'paymentMethod' => 'credit', 'customerId' => $customer->id, 'customerCount' => 2, 'seniorCount' => 1, 'seniorName' => 'Senior Customer', 'seniorIdNumber' => 'SC-001'];
        $this->postJson('/api/pos/checkout', $base)->assertUnprocessable()->assertJsonValidationErrors('items');
        $base['items'][0]['quantity'] = '1.00';
        $item->prices()->update(['is_active' => false]);
        $item->prices()->create(['station_id' => $this->priceStationId, 'amount' => '30.00', 'is_active' => true]);
        $this->postJson('/api/pos/checkout', $base)->assertConflict()->assertJsonPath('currentPrices.0.price', '30.00');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertSame('5.00', $stock->fresh()->quantity);
    }

    public function test_line_subtotals_use_half_up_rounding_before_totaling(): void
    {
        [$user, $station, $item] = $this->context();
        $item->prices()->create(['station_id' => $this->priceStationId, 'amount' => '0.01', 'is_active' => true]);
        $item->prices()->where('amount', '25.00')->update(['is_active' => false]);
        $second = $this->item('ITM-002', 'Second Item', '0.01');
        StationItem::query()->create(['station_id' => $station->id, 'item_id' => $second->id, 'quantity' => '5.00']);
        Sanctum::actingAs($user);
        $this->postJson('/api/pos/checkout', [
            'items' => [['itemId' => $item->id, 'quantity' => '0.50', 'expectedUnitPrice' => '0.01'], ['itemId' => $second->id, 'quantity' => '0.50', 'expectedUnitPrice' => '0.01']],
            'paymentMethod' => 'cash', 'cashReceived' => '0.02',
        ])->assertCreated()->assertJsonPath('order.totalAmount', '0.02');
    }

    public function test_senior_discount_is_authoritative_and_cash_uses_the_discounted_total(): void
    {
        [$user, , $item, $stock] = $this->context();
        $item->prices()->update(['amount' => '400.00']);
        Sanctum::actingAs($user);

        $discountedPayload = [
            'items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '400.00']],
            'paymentMethod' => 'cash', 'customerCount' => 5, 'seniorCount' => 1,
            'seniorName' => 'Juan Dela Cruz', 'seniorIdNumber' => 'SC-001',
        ];
        $this->postJson('/api/pos/checkout', $discountedPayload + ['cashReceived' => '383.99'])
            ->assertUnprocessable()->assertJsonValidationErrors('cashReceived');

        $this->postJson('/api/pos/checkout', [
            'items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '400.00']],
            'paymentMethod' => 'cash', 'cashReceived' => '400.00', 'customerCount' => 5, 'seniorCount' => 1,
            'seniorName' => 'Juan Dela Cruz', 'seniorIdNumber' => 'SC-001',
            'subtotalAmount' => '400.00', 'discountAmount' => '300.00', 'totalAmount' => '100.00',
        ])->assertCreated()
            ->assertJsonPath('order.customerCount', 5)->assertJsonPath('order.seniorCount', 1)
            ->assertJsonPath('order.subtotalAmount', '400.00')->assertJsonPath('order.discountAmount', '16.00')
            ->assertJsonPath('order.totalAmount', '384.00')->assertJsonPath('order.changeAmount', '16.00')
            ->assertJsonPath('order.taxStatusSnapshot', 'NON_VAT')->assertJsonPath('order.vatExemptSales', '384.00')
            ->assertJsonPath('order.items.0.unitPrice', '400.00')->assertJsonPath('order.items.0.subtotal', '400.00');

        $this->assertSame('4.00', $stock->fresh()->quantity);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'SALE', 'quantity_change' => '-1.00']);
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/sale-remittances')->assertOk()->assertJsonPath('data.0.totalAmount', '384.00');
    }

    public function test_single_senior_discount_rounding_is_deterministic(): void
    {
        [$user, , $item] = $this->context();
        Sanctum::actingAs($user);

        foreach ([
            ['price' => '1000.00', 'customers' => 5, 'seniors' => 1, 'discount' => '40.00', 'total' => '960.00'],
            ['price' => '100.00', 'customers' => 1, 'seniors' => 1, 'discount' => '20.00', 'total' => '80.00'],
            ['price' => '100.00', 'customers' => 3, 'seniors' => 1, 'discount' => '6.67', 'total' => '93.33'],
        ] as $case) {
            $item->prices()->update(['amount' => $case['price']]);
            $this->postJson('/api/pos/checkout', [
                'items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => $case['price']]],
                'paymentMethod' => 'cash', 'cashReceived' => $case['price'],
                'customerCount' => $case['customers'], 'seniorCount' => $case['seniors'],
                'seniorName' => 'Senior Customer', 'seniorIdNumber' => 'SC-001',
            ])->assertCreated()->assertJsonPath('order.discountAmount', $case['discount'])->assertJsonPath('order.totalAmount', $case['total']);
        }
    }

    public function test_order_tax_snapshot_does_not_change_with_later_configuration(): void
    {
        [$user, , $item] = $this->context();
        Sanctum::actingAs($user);
        $response = $this->postJson('/api/pos/checkout', $this->payload($item->id))->assertCreated();
        $orderId = $response->json('order.id');

        TaxSetting::query()->findOrFail(1)->update(['vat_rate' => '18.00']);

        $order = Order::query()->findOrFail($orderId);
        $this->assertSame('NON_VAT', $order->tax_status_snapshot);
        $this->assertNull($order->vat_rate_snapshot);
        $this->assertSame('25.00', $order->vat_exempt_sales);
        $this->getJson("/api/orders/{$orderId}")->assertOk()
            ->assertJsonPath('order.vatRateSnapshot', null)
            ->assertJsonPath('order.vatExemptSales', '25.00');
    }

    public function test_discount_counts_are_validated_as_positive_whole_numbers(): void
    {
        [$user, , $item] = $this->context();
        Sanctum::actingAs($user);
        $base = ['items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '25.00']], 'paymentMethod' => 'cash', 'cashReceived' => '25.00', 'seniorName' => 'Senior Customer', 'seniorIdNumber' => 'SC-001'];

        foreach ([[0, 1], [-1, 1], [3.5, 1], [3, 0], [3, -1], [3, 1.5]] as [$customers, $seniors]) {
            $this->postJson('/api/pos/checkout', $base + ['customerCount' => $customers, 'seniorCount' => $seniors])->assertUnprocessable();
        }
        $this->postJson('/api/pos/checkout', array_merge($base, ['customerCount' => 4, 'seniorCount' => 44]))
            ->assertUnprocessable()->assertJsonValidationErrors('seniorCount');
        $this->postJson('/api/pos/checkout', $base + ['customerCount' => 3])->assertUnprocessable()->assertJsonValidationErrors('seniorCount');
        $this->postJson('/api/pos/checkout', $base + ['seniorCount' => 1])->assertUnprocessable()->assertJsonValidationErrors('customerCount');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_credit_discount_flows_to_monitoring_remittance_and_or_history(): void
    {
        [$user, , $item, $stock] = $this->context();
        $item->prices()->update(['amount' => '1000.00']);
        $customer = Customer::query()->create(['name' => 'Senior Customer', 'address' => 'CMU', 'credit_limit' => '1000.00']);
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/pos/checkout', [
            'items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '1000.00']],
            'paymentMethod' => 'credit', 'customerId' => $customer->id, 'customerCount' => 5, 'seniorCount' => 1,
            'seniorName' => 'Senior Customer', 'seniorIdNumber' => 'SC-001',
        ])->assertCreated()->assertJsonPath('order.subtotalAmount', '1000.00')->assertJsonPath('order.discountAmount', '40.00')
            ->assertJsonPath('order.totalAmount', '960.00')->assertJsonPath('order.cashReceived', null);

        $this->assertSame('4.00', $stock->fresh()->quantity);
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/credit-monitoring')->assertOk()->assertJsonPath('data.0.totalAmount', '960.00');
        $this->getJson('/api/or-transactions')->assertOk()->assertJsonPath('data.0.totalAmount', '960.00');
        $this->getJson('/api/or-transactions/'.$response->json('order.id'))->assertOk()
            ->assertJsonPath('order.subtotalAmount', '1000.00')->assertJsonPath('order.discountAmount', '40.00')
            ->assertJsonPath('order.customerCount', 5)->assertJsonPath('order.seniorCount', 1);
    }

    public function test_order_item_failure_rolls_back_order_and_inventory(): void
    {
        [$user, , $item, $stock] = $this->context();
        Sanctum::actingAs($user);
        Event::listen('eloquent.creating: '.OrderItem::class, fn () => throw new \RuntimeException('Forced item failure'));

        try {
            $this->withoutExceptionHandling()->postJson('/api/pos/checkout', $this->payload($item->id));
            $this->fail('Expected the forced order item failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Forced item failure', $exception->getMessage());
        } finally {
            Event::forget('eloquent.creating: '.OrderItem::class);
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame('5.00', $stock->fresh()->quantity);
    }

    public function test_stock_update_failure_rolls_back_order_items_and_all_stock(): void
    {
        [$user, , $item, $stock] = $this->context();
        Sanctum::actingAs($user);
        Event::listen('eloquent.updating: '.StationItem::class, fn () => throw new \RuntimeException('Forced stock failure'));

        try {
            $this->withoutExceptionHandling()->postJson('/api/pos/checkout', $this->payload($item->id));
            $this->fail('Expected the forced stock failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Forced stock failure', $exception->getMessage());
        } finally {
            Event::forget('eloquent.updating: '.StationItem::class);
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertSame('5.00', $stock->fresh()->quantity);
    }

    /** @return array{User, Station, Item, StationItem} */
    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $this->priceStationId = $station->id;
        $user = User::factory()->endUser()->create(['station_id' => $station->id]);
        $item = $this->item();
        $stock = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '5.00']);

        return [$user, $station, $item, $stock];
    }

    private function item(string $code = 'ITM-001', string $name = 'Test Item', string $price = '25.00'): Item
    {
        $item = Item::query()->create(['item_code' => $code, 'name' => $name, 'units_backup' => 'PACK', 'unit' => '1', 'price' => $price]);
        Price::query()->create(['station_id' => $this->priceStationId, 'item_id' => $item->id, 'amount' => $price, 'is_active' => true]);

        return $item;
    }

    private function payload(?int $itemId = null, string $quantity = '1.00', string $cash = '100.00'): array
    {
        return ['items' => [['itemId' => $itemId ?? 1, 'quantity' => $quantity, 'expectedUnitPrice' => '25.00']], 'paymentMethod' => 'cash', 'cashReceived' => $cash];
    }
}
