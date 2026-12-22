<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Price;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PosTransactionControlsApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_misc_classification_is_stored_on_orders_without_a_second_transaction_table(): void
    {
        $this->assertTrue(Schema::hasColumns('orders', ['transaction_type', 'misc_reference_number', 'misc_payer_name', 'misc_description']));
        $this->assertFalse(Schema::hasTable('misc_collections'));
    }

    public function test_one_senior_identity_is_required_when_all_customers_are_seniors(): void
    {
        [$cashier, , $item] = $this->context('400.00');
        Sanctum::actingAs($cashier);
        $payload = $this->checkoutPayload($item, '1.00', '400.00') + ['customerCount' => 4, 'seniorCount' => 4];

        $this->postJson('/api/pos/checkout', $payload)->assertUnprocessable()->assertJsonValidationErrors(['seniorName', 'seniorIdNumber']);
        $this->postJson('/api/pos/checkout', $payload + ['seniorName' => 'Juan Dela Cruz', 'seniorIdNumber' => 'SC-1'])
            ->assertCreated()->assertJsonPath('order.discountAmount', '80.00')->assertJsonPath('order.totalAmount', '320.00')
            ->assertJsonPath('order.seniorName', 'Juan Dela Cruz')->assertJsonPath('order.seniorIdNumber', 'SC-1');
        $this->assertDatabaseHas('orders', ['senior_count' => 4, 'senior_name' => 'Juan Dela Cruz', 'senior_id_number' => 'SC-1']);
    }

    public function test_full_void_preserves_sale_and_or_and_restores_inventory_once(): void
    {
        [$cashier, , $item, $stock] = $this->context();
        Sanctum::actingAs($cashier);
        $sale = $this->postJson('/api/pos/checkout', $this->checkoutPayload($item, '2.00'))->assertCreated();
        $orderId = $sale->json('order.id');
        $orNumber = $sale->json('order.orNumber');

        $this->postJson("/api/orders/{$orderId}/void", ['reason' => 'Customer cancelled order'])->assertOk()
            ->assertJsonPath('order.status', 'VOIDED')->assertJsonPath('order.orNumber', $orNumber)
            ->assertJsonPath('order.voidAmount', '50.00')->assertJsonPath('order.netAmount', '0.00');

        $this->assertSame('20.00', $stock->fresh()->quantity);
        $this->assertDatabaseHas('orders', ['id' => $orderId, 'status' => 'VOIDED', 'void_reason' => 'Customer cancelled order']);
        $this->assertDatabaseHas('order_item_voids', ['order_id' => $orderId, 'quantity' => '2.00', 'amount' => '50.00']);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'VOID', 'quantity_change' => '2.00']);
        $this->postJson("/api/orders/{$orderId}/void", ['reason' => 'Again'])->assertConflict();
        $this->assertSame('20.00', $stock->fresh()->quantity);
    }

    public function test_partial_void_is_cumulative_and_never_edits_original_order_item(): void
    {
        [$cashier, , $item, $stock] = $this->context();
        Sanctum::actingAs($cashier);
        $sale = $this->postJson('/api/pos/checkout', $this->checkoutPayload($item, '3.00'))->assertCreated();
        $orderId = $sale->json('order.id');
        $lineId = $sale->json('order.items.0.orderItemId');

        $this->postJson("/api/orders/{$orderId}/items/{$lineId}/void", ['quantity' => '1.00', 'reason' => 'Wrong quantity'])
            ->assertOk()->assertJsonPath('order.status', 'PARTIALLY_VOIDED')->assertJsonPath('order.items.0.quantity', '3.00')
            ->assertJsonPath('order.items.0.remainingQuantity', '2.00');
        $this->postJson("/api/orders/{$orderId}/items/{$lineId}/void", ['quantity' => '3.00', 'reason' => 'Too much'])->assertConflict();
        $this->postJson("/api/orders/{$orderId}/items/{$lineId}/void", ['quantity' => '2.00', 'reason' => 'Customer cancelled remainder'])
            ->assertOk()->assertJsonPath('order.status', 'VOIDED')->assertJsonPath('order.netAmount', '0.00');
        $this->assertSame('20.00', $stock->fresh()->quantity);
    }

    public function test_selected_item_quantities_are_voided_atomically(): void
    {
        [$cashier, $station, $first, $firstStock] = $this->context();
        $second = Item::query()->create(['item_code' => 'ITM-2', 'name' => 'Second Item', 'units_backup' => 'PCS', 'unit' => 'PCS', 'price' => '10.00']);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $second->id, 'amount' => '10.00', 'is_active' => true]);
        $secondStock = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $second->id, 'quantity' => '20.00']);
        Sanctum::actingAs($cashier);
        $sale = $this->postJson('/api/pos/checkout', ['items' => [
            ['itemId' => $first->id, 'quantity' => '3.00', 'expectedUnitPrice' => '25.00'],
            ['itemId' => $second->id, 'quantity' => '4.00', 'expectedUnitPrice' => '10.00'],
        ], 'paymentMethod' => 'cash', 'cashReceived' => '115.00'])->assertCreated();
        $lines = collect($sale->json('order.items'))->keyBy('itemId');
        $payload = ['reason' => 'Customer changed quantities', 'items' => [
            ['orderItemId' => $lines[$first->id]['orderItemId'], 'quantity' => '1.00'],
            ['orderItemId' => $lines[$second->id]['orderItemId'], 'quantity' => '2.00'],
        ]];

        $this->postJson('/api/orders/'.$sale->json('order.id').'/items/void', $payload)
            ->assertOk()->assertJsonPath('order.status', 'PARTIALLY_VOIDED')->assertJsonPath('order.voidAmount', '45.00');
        $this->assertSame('18.00', $firstStock->fresh()->quantity);
        $this->assertSame('18.00', $secondStock->fresh()->quantity);
        $this->assertDatabaseCount('order_item_voids', 2);
    }

    public function test_void_blocks_paid_credit_remitted_cash_and_partial_senior_orders(): void
    {
        [$cashier, , $item] = $this->context('100.00');
        $customer = Customer::query()->create(['name' => 'Credit Customer', 'address' => 'CMU', 'credit_limit' => '500.00']);
        Sanctum::actingAs($cashier);
        $credit = $this->postJson('/api/pos/checkout', $this->checkoutPayload($item, '1.00', '100.00', 'credit', $customer->id))->assertCreated();
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $this->postJson('/api/credit-orders/'.$credit->json('order.id').'/payments', ['amount' => '10.00', 'paid_at' => '2026-11-16T10:00', 'description' => 'Part payment'])->assertCreated();
        Sanctum::actingAs($cashier);
        $this->postJson('/api/orders/'.$credit->json('order.id').'/void', ['reason' => 'Cancel'])->assertConflict();

        $cash = $this->postJson('/api/pos/checkout', $this->checkoutPayload($item, '1.00', '100.00'))->assertCreated();
        Sanctum::actingAs($admin);
        $this->postJson('/api/sale-remittances', ['order_ids' => [$cash->json('order.id')]])->assertOk();
        Sanctum::actingAs($cashier);
        $this->postJson('/api/orders/'.$cash->json('order.id').'/void', ['reason' => 'Cancel'])->assertConflict();

        $senior = $this->postJson('/api/pos/checkout', $this->checkoutPayload($item, '1.00', '100.00') + ['customerCount' => 2, 'seniorCount' => 1, 'seniorName' => 'Senior One', 'seniorIdNumber' => 'SC-1'])->assertCreated();
        $this->postJson('/api/orders/'.$senior->json('order.id').'/items/'.$senior->json('order.items.0.orderItemId').'/void', ['quantity' => '1.00', 'reason' => 'Wrong'])->assertConflict();
    }

    public function test_pos_shortcuts_are_unique_searchable_and_station_scoped(): void
    {
        [$cashier, $station, $item] = $this->context();
        $other = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $otherCashier = User::factory()->endUser()->create(['station_id' => $other->id]);
        $base = ['item_code' => 'DUP', 'name' => 'Duplicate', 'units_backup' => 'PCS', 'unit' => 'PCS', 'pos_shortcut' => 1];
        $edit = ['item_code' => $item->item_code, 'name' => $item->name, 'units_backup' => $item->units_backup, 'unit' => $item->unit, 'shortcut_station_id' => $station->id];

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->putJson("/api/items/{$item->id}", $edit)->assertUnprocessable()->assertJsonValidationErrors('pos_shortcut');
        $this->putJson("/api/items/{$item->id}", $edit + ['pos_shortcut' => 1])->assertOk();
        $this->putJson("/api/items/{$item->id}", $edit + ['pos_shortcut' => 1])->assertOk();
        $this->putJson("/api/items/{$item->id}", [...$edit, 'shortcut_station_id' => $other->id, 'pos_shortcut' => 7])->assertNotFound();
        $this->postJson('/api/items', $base)->assertUnprocessable()->assertJsonValidationErrors('pos_shortcut');
        $this->assertDatabaseMissing('items', ['item_code' => 'DUP']);

        foreach (['1..2', '1.01', 1.1, '1.2.'] as $invalid) {
            $this->putJson("/api/items/{$item->id}", $edit + ['pos_shortcut' => $invalid])
                ->assertUnprocessable()->assertJsonValidationErrors('pos_shortcut');
        }
        $dottedItems = [];
        foreach (['1.1', '1.1.2'] as $shortcut) {
            $product = [...$base, 'item_code' => "RICE-{$shortcut}", 'pos_shortcut' => $shortcut, 'initial_selling_price' => '25.00'];
            $id = $this->postJson('/api/items', $product)->assertCreated()->assertJsonPath('item.pos_shortcut', $shortcut)->json('item.id');
            StationItem::query()->create(['station_id' => $station->id, 'item_id' => $id, 'quantity' => '3.00']);
            $this->putJson("/api/items/{$item->id}", $edit + ['pos_shortcut' => $shortcut])
                ->assertUnprocessable()->assertJsonValidationErrors('pos_shortcut');
            $dottedItems[$shortcut] = $id;
        }

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $other->id]));
        $otherItemId = $this->postJson('/api/items', $base + ['initial_selling_price' => '25.00'])->assertCreated()->json('item.id');
        StationItem::query()->create(['station_id' => $other->id, 'item_id' => $otherItemId, 'quantity' => '3.00']);
        $this->assertDatabaseCount('station_item_shortcuts', 4);

        Sanctum::actingAs($cashier);
        $this->getJson('/api/pos/shortcuts?search=1')->assertOk()->assertJsonPath('items.0.pos_shortcut', '1')->assertJsonPath('items.0.id', $item->id);
        $this->getJson('/api/pos/items?search=1')->assertOk()->assertJsonFragment(['pos_shortcut' => '1']);
        foreach ($dottedItems as $shortcut => $id) {
            $this->getJson("/api/pos/shortcuts?search={$shortcut}")->assertOk()
                ->assertJsonPath('items.0.id', $id)->assertJsonPath('items.0.pos_shortcut', $shortcut);
            $this->getJson("/api/pos/items?search={$shortcut}")->assertOk()->assertJsonFragment(['pos_shortcut' => $shortcut]);
        }
        Sanctum::actingAs($otherCashier);
        $this->getJson('/api/pos/shortcuts?search=1')->assertOk()->assertJsonPath('items.0.id', $otherItemId);
        $this->getJson('/api/pos/shortcuts?search=1.1')->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_misc_checkout_uses_shared_or_sequence_and_normal_order_inventory_path(): void
    {
        [$cashier, , $item, $stock] = $this->context();
        Sanctum::actingAs($cashier);
        $first = $this->postJson('/api/pos/checkout', $this->checkoutPayload($item))->assertCreated();
        $miscPayload = $this->checkoutPayload($item, '2.00') + ['transactionType' => 'MISC'];
        $this->postJson('/api/pos/checkout', $miscPayload)
            ->assertUnprocessable()->assertJsonValidationErrors(['miscReferenceNumber', 'miscPayerName']);
        $misc = $this->postJson('/api/pos/checkout', $miscPayload + [
            'miscReferenceNumber' => '05015',
            'miscPayerName' => 'Organization A',
            'miscDescription' => '   ',
        ])->assertCreated()->assertJsonPath('order.transactionType', 'MISC')
            ->assertJsonPath('order.miscReferenceNumber', '05015')
            ->assertJsonPath('order.miscPayerName', 'Organization A')
            ->assertJsonPath('order.miscDescription', null)
            ->assertJsonPath('order.totalAmount', '50.00')
            ->assertJsonPath('order.orNumber', preg_replace('/000001$/', '000002', $first->json('order.orNumber')));
        $this->postJson('/api/pos/checkout', $this->checkoutPayload($item))->assertCreated()
            ->assertJsonPath('order.orNumber', preg_replace('/000001$/', '000003', $first->json('order.orNumber')));
        $this->assertSame('16.00', $stock->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 3);
        $this->assertDatabaseHas('orders', ['id' => $misc->json('order.id'), 'transaction_type' => 'MISC', 'misc_reference_number' => '05015']);

        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $stock->station_id]));
        $this->getJson('/api/accounting-dashboard')->assertOk()->assertJsonPath('summary.miscCollectionsToday', '50.00');
        $this->getJson('/api/or-transactions')->assertOk()->assertJsonFragment(['transactionType' => 'MISC', 'orNumber' => $misc->json('order.orNumber')]);
        $this->getJson('/api/misc-orders?search=05015')->assertOk()->assertJsonPath('data.0.miscReferenceNumber', '05015');
        $this->getJson('/api/sale-remittances')->assertOk()->assertJsonFragment(['transactionType' => 'MISC']);

        Sanctum::actingAs($cashier);
        $this->postJson('/api/orders/'.$misc->json('order.id').'/void', ['reason' => 'Not supported'])->assertConflict();
    }

    public function test_misc_credit_uses_customer_debt_and_is_separate_in_sales_reports(): void
    {
        [$cashier, $station, $item] = $this->context();
        $customer = Customer::query()->create(['name' => 'Organization Customer', 'address' => 'CMU', 'credit_limit' => '500.00']);
        Sanctum::actingAs($cashier);
        $misc = $this->postJson('/api/pos/checkout', $this->checkoutPayload($item, '2.00', '25.00', 'credit', $customer->id) + [
            'transactionType' => 'MISC',
            'miscReferenceNumber' => 'LIQ-100',
            'miscPayerName' => 'Organization Customer',
            'miscDescription' => 'Audit liquidation',
        ])->assertCreated()->assertJsonPath('order.transactionType', 'MISC')->assertJsonPath('order.paymentMethod', 'credit');

        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $station->id]));
        $this->getJson('/api/credit-monitoring')->assertOk()->assertJsonPath('data.0.id', $misc->json('order.id'))
            ->assertJsonPath('data.0.transactionType', 'MISC')->assertJsonPath('data.0.outstandingBalance', '50.00');
        $this->getJson('/api/reports/sales?period=today&station_id='.$station->id)->assertOk()
            ->assertJsonPath('summary.transactions', 1)
            ->assertJsonPath('summary.productSales', '0.00')
            ->assertJsonPath('summary.miscSales', '50.00')
            ->assertJsonPath('summary.totalSales', '50.00')
            ->assertJsonPath('orders.data.0.transactionType', 'MISC');
        $this->getJson('/api/reports/sales/'.$misc->json('order.id'))->assertOk()
            ->assertJsonPath('order.transactionType', 'MISC');
        $this->getJson('/api/accounting-dashboard')->assertOk()->assertJsonPath('summary.totalCreditSales', '0.00')
            ->assertJsonPath('summary.unpaidCredit', '50.00')->assertJsonPath('summary.miscCollectionsToday', '50.00');
    }

    public function test_financial_reports_reconcile_the_same_posted_orders(): void
    {
        $date = '2026-11-16';
        $this->travelTo(CarbonImmutable::parse($date.' 10:00:00', 'Asia/Manila'));
        [$cashier, $station, $item, $stock] = $this->context('100.00');
        $customer = Customer::query()->create(['name' => 'Reconciliation Customer', 'address' => 'CMU', 'credit_limit' => '500.00']);
        $misc = [
            'transactionType' => 'MISC',
            'miscReferenceNumber' => 'FIXTURE-1',
            'miscPayerName' => 'Reconciliation Customer',
            'miscDescription' => 'Liquidation',
        ];
        Sanctum::actingAs($cashier);
        $checkout = fn (array $payload) => $this->postJson('/api/pos/checkout', $payload)->assertCreated();
        $senior = $checkout($this->checkoutPayload($item, '10.00', '100.00') + [
            'customerCount' => 4, 'seniorCount' => 1, 'seniorName' => 'Senior Customer', 'seniorIdNumber' => 'SC-1',
        ])->assertJsonPath('order.discountAmount', '50.00')->assertJsonPath('order.totalAmount', '950.00')
            ->assertJsonPath('order.changeAmount', '50.00');
        $credit = $checkout($this->checkoutPayload($item, '2.00', '100.00', 'credit', $customer->id));
        $checkout($this->checkoutPayload($item, '1.00', '100.00') + $misc);
        $checkout($this->checkoutPayload($item, '1.00', '100.00', 'credit', $customer->id) + $misc);
        $partial = $checkout($this->checkoutPayload($item, '3.00', '100.00'));
        $full = $checkout($this->checkoutPayload($item, '1.00', '100.00'));
        $this->postJson('/api/orders/'.$partial->json('order.id').'/items/'.$partial->json('order.items.0.orderItemId').'/void', [
            'quantity' => '1.00', 'reason' => 'One item returned',
        ])->assertOk()->assertJsonPath('order.netAmount', '200.00');
        $this->postJson('/api/orders/'.$full->json('order.id').'/void', ['reason' => 'Sale cancelled'])
            ->assertOk()->assertJsonPath('order.netAmount', '0.00');

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/dashboard?station_id='.$station->id)->assertOk()
            ->assertJsonPath('summary.sales', '1550.00')->assertJsonPath('summary.transactions', 5)
            ->assertJsonPath('summary.cash', '1150.00')->assertJsonPath('summary.credit', '200.00')
            ->assertJsonPath('summary.misc', '200.00')->assertJsonPath('summary.unremittedCash', '1250.00')
            ->assertJsonPath('orders.meta.total', 4)->assertJsonFragment(['status' => 'VOIDED']);

        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $station->id]));
        $this->postJson('/api/credit-orders/'.$credit->json('order.id').'/payments', [
            'amount' => '60.00', 'paid_at' => $date.'T10:00',
        ])->assertCreated()->assertJsonPath('order.outstandingBalance', '140.00');
        $this->postJson('/api/sale-remittances', ['order_ids' => [$senior->json('order.id'), $full->json('order.id')]])
            ->assertConflict();
        $this->assertDatabaseHas('orders', ['id' => $senior->json('order.id'), 'remitted_at' => null]);
        $this->assertDatabaseHas('orders', ['id' => $full->json('order.id'), 'remitted_at' => null]);
        $this->postJson('/api/sale-remittances', ['order_ids' => [$senior->json('order.id'), $partial->json('order.id')]])
            ->assertOk()->assertJsonPath('remitTotal', '1150.00');
        $this->getJson('/api/sale-remittances')->assertOk()->assertJsonPath('meta.total', 3);
        $this->getJson('/api/credit-monitoring')->assertOk()->assertJsonPath('totalAmount', '240.00');
        $this->getJson('/api/accounting-dashboard')->assertOk()->assertJsonPath('summary.unremittedCashSales', '100.00');
        $this->getJson('/api/reports/sales?period=today')->assertOk()
            ->assertJsonPath('summary.transactions', 6)->assertJsonPath('summary.totalSales', '1550.00')
            ->assertJsonPath('summary.productSales', '1350.00')->assertJsonPath('summary.miscSales', '200.00')
            ->assertJsonPath('summary.cashProductSales', '1150.00')->assertJsonPath('summary.customerReceivableSales', '200.00')
            ->assertJsonPath('summary.seniorDiscounts', '50.00')->assertJsonPath('summary.voidSales', '200.00');

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->getJson('/api/reports/cashiers?period=today')->assertOk()
            ->assertJsonPath('cashiers.0.total', '1550.00')->assertJsonPath('cashiers.0.items.0.quantity', '16.00')
            ->assertJsonPath('cashiers.0.items.0.amount', '1600.00')->assertJsonCount(1, 'cashiers.0.items');
        $this->getJson('/api/daily-reading?date='.$date)->assertOk()
            ->assertJsonPath('categories.0.transaction_count', 2)->assertJsonPath('categories.0.amount', '1150.00')
            ->assertJsonPath('categories.1.transaction_count', 1)->assertJsonPath('categories.1.amount', '200.00')
            ->assertJsonPath('categories.2.transaction_count', 2)->assertJsonPath('categories.2.amount', '200.00')
            ->assertJsonPath('total.transaction_count', 5)->assertJsonPath('total.amount', '1550.00');
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        $this->getJson('/api/dashboard?payment_method=credit')->assertOk()
            ->assertJsonPath('summary.sales', '1550.00')->assertJsonPath('summary.transactions', 5)
            ->assertJsonPath('summary.cash', '1150.00')->assertJsonPath('summary.credit', '200.00')
            ->assertJsonPath('summary.misc', '200.00')->assertJsonPath('summary.unremittedCash', '100.00')
            ->assertJsonPath('orders.meta.total', 1);
        $this->assertSame('4.00', $stock->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 8);
    }

    /** @return array{User, Station, Item, StationItem} */
    private function context(string $price = '25.00'): array
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'CMU']);
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        $item = Item::query()->create(['item_code' => 'ITM-1', 'name' => 'Test Item', 'units_backup' => 'PCS', 'unit' => 'PCS', 'price' => $price]);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => $price, 'is_active' => true]);
        $stock = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '20.00']);

        return [$cashier, $station, $item, $stock];
    }

    private function checkoutPayload(Item $item, string $quantity = '1.00', string $price = '25.00', string $paymentMethod = 'cash', ?int $customerId = null): array
    {
        return ['items' => [['itemId' => $item->id, 'quantity' => $quantity, 'expectedUnitPrice' => $price]], 'paymentMethod' => $paymentMethod]
            + ($paymentMethod === 'cash' ? ['cashReceived' => '1000.00'] : ['customerId' => $customerId]);
    }
}
