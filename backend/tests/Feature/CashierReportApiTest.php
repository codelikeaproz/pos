<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemVoid;
use App\Models\Price;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CashierReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_posted_sales_and_misc_merge_compatible_lines_and_preserve_rounded_amounts(): void
    {
        $date = '2026-11-16';
        $this->travelTo(CarbonImmutable::parse($date.' 10:00:00', 'Asia/Manila'));
        [$station, $cashier] = $this->context();
        $rice = Item::query()->create(['item_code' => 'N-1', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup']);
        $fraction = Item::query()->create(['item_code' => 'N-2', 'name' => 'Grain', 'units_backup' => 'kg', 'unit' => 'kg']);
        foreach ([[$rice, '15.00'], [$fraction, '0.01']] as [$item, $price]) {
            Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => $price, 'is_active' => true]);
            StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '20.00']);
        }
        $customer = Customer::query()->create(['name' => 'Report Customer', 'address' => 'CMU']);
        $creditOrders = [];
        $netTotals = [];

        Sanctum::actingAs($cashier);
        foreach ([['cash', 'SALE', '2.00'], ['credit', 'SALE', '3.00'], ['cash', 'MISC', '6.00'], ['credit', 'MISC', '4.00']] as [$method, $type, $quantity]) {
            $payload = ['paymentMethod' => $method, 'transactionType' => $type, 'items' => [
                ['itemId' => $rice->id, 'quantity' => $quantity, 'expectedUnitPrice' => '15.00'],
                ['itemId' => $fraction->id, 'quantity' => '0.50', 'expectedUnitPrice' => '0.01'],
            ]];
            $payload += $method === 'cash' ? ['cashReceived' => '100.00'] : ['customerId' => $customer->id];
            if ($type === 'MISC') {
                $payload += ['miscReferenceNumber' => 'REPORT-'.$method, 'miscPayerName' => 'Report Payer', 'miscDescription' => 'Liquidation'];
            }
            if ($type === 'MISC' && $method === 'cash') {
                $payload += ['customerCount' => 2, 'seniorCount' => 1, 'seniorName' => 'Senior Customer', 'seniorIdNumber' => 'SC-REPORT'];
            }
            $order = $this->postJson('/api/pos/checkout', $payload)->assertCreated()->json('order');
            $netTotals[] = $order['totalAmount'];
            if ($method === 'credit') {
                $creditOrders[] = $order['id'];
            }
        }

        $url = '/api/reports/cashiers?period=today';
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $station->id]));
        $report = $this->getJson($url)->assertOk()->assertJsonCount(1, 'cashiers')->assertJsonCount(2, 'cashiers.0.items')
            ->assertJsonPath('cashiers.0.items.0', ['itemCode' => 'N-2', 'itemName' => 'GRAIN', 'quantity' => '2.00', 'unit' => 'KG', 'unitPrice' => '0.01', 'amount' => '0.04'])
            ->assertJsonPath('cashiers.0.items.1', ['itemCode' => 'N-1', 'itemName' => 'RICE', 'quantity' => '15.00', 'unit' => 'CUP', 'unitPrice' => '15.00', 'amount' => '225.00'])
            ->assertJsonPath('cashiers.0.subtotal', '225.04')
            ->assertJsonPath('cashiers.0.seniorDiscountTotal', '9.00')
            ->assertJsonPath('cashiers.0.total', '216.04')->json();
        foreach ($creditOrders as $orderId) {
            $this->postJson("/api/credit-orders/{$orderId}/payments", ['amount' => '5.00', 'paid_at' => $date.'T10:00'])->assertCreated();
        }
        $this->getJson($url)->assertOk()->assertExactJson($report);

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->getJson('/api/daily-reading?date='.$date)->assertOk()
            ->assertJsonPath('categories.0.transaction_count', 1)->assertJsonPath('categories.0.amount', $netTotals[0])
            ->assertJsonPath('categories.1.transaction_count', 1)->assertJsonPath('categories.1.amount', $netTotals[1])
            ->assertJsonPath('categories.2.transaction_count', 2)->assertJsonPath('categories.2.amount', '141.02')
            ->assertJsonPath('total.amount', '216.04');
        $this->assertDatabaseCount('orders', 4);
        $this->assertDatabaseCount('order_items', 8);
        $this->assertDatabaseCount('inventory_movements', 8);
        $this->assertDatabaseCount('credit_payments', 2);
        $this->assertDatabaseHas('station_items', ['station_id' => $station->id, 'item_id' => $rice->id, 'quantity' => '5.00']);
    }

    public function test_identical_discounts_count_per_order_and_a_fully_voided_discount_is_excluded(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 10:00:00', 'Asia/Manila'));
        [$station, $cashier] = $this->context();
        $item = Item::query()->create(['item_code' => 'DISC', 'name' => 'Discount fixture', 'units_backup' => 'pc', 'unit' => 'pc']);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '100.00', 'is_active' => true]);
        StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '4.00']);
        $payload = ['items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '100.00']],
            'paymentMethod' => 'cash', 'cashReceived' => '100.00', 'customerCount' => 2, 'seniorCount' => 1,
            'seniorName' => 'Senior Customer', 'seniorIdNumber' => 'SC-REPORT'];
        Sanctum::actingAs($cashier);
        for ($sale = 0; $sale < 2; $sale++) {
            $this->postJson('/api/pos/checkout', $payload)->assertCreated()->assertJsonPath('order.discountAmount', '10.00');
        }
        $order = $this->postJson('/api/pos/checkout', $payload)->assertCreated()->assertJsonPath('order.discountAmount', '10.00')->json('order');
        $this->postJson('/api/orders/'.$order['id'].'/items/'.$order['items'][0]['orderItemId'].'/void', [
            'quantity' => '0.50', 'reason' => 'Partial check',
        ])->assertConflict();
        $this->postJson('/api/orders/'.$order['id'].'/void', ['reason' => 'Sale cancelled'])->assertOk();

        $this->getJson('/api/reports/cashiers?period=today')->assertOk()
            ->assertJsonPath('cashiers.0.items.0.quantity', '2.00')
            ->assertJsonPath('cashiers.0.subtotal', '200.00')
            ->assertJsonPath('cashiers.0.seniorDiscountTotal', '20.00')
            ->assertJsonPath('cashiers.0.total', '180.00');
    }

    public function test_summary_preserves_historical_values_when_a_stored_total_does_not_reconcile(): void
    {
        [$station, $cashier] = $this->context();
        $order = $this->order($station, $cashier, 'cash', '8.00', 'HISTORICAL', '1.00', '15.00');
        $order->update(['subtotal_amount' => '15.00', 'discount_amount' => '4.00']);
        $order->orderItems()->update(['subtotal' => '15.00']);

        Sanctum::actingAs($cashier);
        $this->getJson('/api/reports/cashiers')->assertOk()
            ->assertJsonPath('cashiers.0.subtotal', '15.00')
            ->assertJsonPath('cashiers.0.seniorDiscountTotal', '4.00')
            ->assertJsonPath('cashiers.0.total', '8.00');
    }

    public function test_report_groups_net_items_by_cashier_and_uses_actual_discounted_total(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 10:00:00', 'Asia/Manila'));
        [$station, $cashierOne, $cashierTwo, $otherStation, $otherCashier] = $this->context();
        $discounted = $this->order($station, $cashierOne, 'cash', '90.00', 'ITEM-1', '2.00', '50.00');
        $discounted->update(['subtotal_amount' => '100.00', 'discount_amount' => '10.00']);
        $discounted->orderItems()->update(['subtotal' => '100.00']);
        $this->order($station, $cashierOne, 'credit', '60.00', 'ITEM-2', '2.00', '30.00');
        $voided = $this->order($station, $cashierTwo, 'cash', '200.00', 'ITEM-3', '2.00', '100.00');
        $voided->update(['status' => 'PARTIALLY_VOIDED']);
        OrderItemVoid::query()->create(['order_id' => $voided->id, 'order_item_id' => $voided->orderItems()->firstOrFail()->id, 'quantity' => '0.50', 'amount' => '50.00', 'reason' => 'Test void', 'voided_by_id' => $cashierTwo->id, 'voided_at' => now()]);
        $this->misc($station, $cashierOne, '30.00', 'MISC-1');
        $this->misc($station, $cashierTwo, '20.00', 'MISC-2');
        $this->misc($otherStation, $otherCashier, '999.00', 'OTHER');
        $this->order($station, $cashierOne, 'cash', '500.00', 'UNPOSTED', '1.00', '500.00')->update(['status' => 'DRAFT']);
        $this->misc($station, $cashierOne, '100.00', 'NO-ITEMS')->orderItems()->delete();

        Sanctum::actingAs(User::factory()->admin()->create());
        $response = $this->getJson('/api/reports/cashiers?period=today&station_id='.$station->id)->assertOk();
        $response->assertJsonCount(2, 'cashiers')
            ->assertJsonPath('cashiers.0.cashier.name', 'Cashier One')
            ->assertJsonPath('cashiers.0.subtotal', '190.00')
            ->assertJsonPath('cashiers.0.seniorDiscountTotal', '10.00')
            ->assertJsonPath('cashiers.0.total', '180.00')
            ->assertJsonPath('cashiers.0.items.0.itemCode', 'ITEM-1')
            ->assertJsonPath('cashiers.0.items.0.quantity', '2.00')
            ->assertJsonPath('cashiers.0.items.0.unitPrice', '50.00')
            ->assertJsonPath('cashiers.0.items.0.amount', '100.00')
            ->assertJsonPath('cashiers.0.items.1.itemCode', 'ITEM-2')
            ->assertJsonPath('cashiers.0.items.2.amount', '30.00')
            ->assertJsonPath('cashiers.1.cashier.name', 'Cashier Two')
            ->assertJsonPath('cashiers.1.subtotal', '170.00')
            ->assertJsonPath('cashiers.1.seniorDiscountTotal', '0.00')
            ->assertJsonPath('cashiers.1.total', '170.00')
            ->assertJsonPath('cashiers.1.items.0.quantity', '1.50')
            ->assertJsonPath('cashiers.1.items.0.amount', '150.00')
            ->assertJsonMissingPath('cashiers.0.miscPayments');
    }

    public function test_station_scoped_roles_include_misc_only_cashiers_without_foreign_sales(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 10:00:00', 'Asia/Manila'));
        [$station, $cashier, $miscOnlyCashier, $otherStation, $otherCashier] = $this->context();
        $this->order($station, $cashier, 'cash', '25.00', 'OWN-ITEM', '1.00', '25.00');
        $this->order($otherStation, $otherCashier, 'cash', '90.00', 'OTHER-ITEM', '1.00', '90.00');
        $this->misc($station, $cashier, '25.00', 'OWN');
        $this->misc($station, $miscOnlyCashier, '40.00', 'MISC-ONLY', 'credit');
        $this->misc($otherStation, $otherCashier, '90.00', 'OTHER')->update(['discount_amount' => '15.00', 'total_amount' => '75.00']);

        foreach ([$cashier, User::factory()->manager()->create(['station_id' => $station->id]), User::factory()->accounting()->create(['station_id' => $station->id])] as $viewer) {
            Sanctum::actingAs($viewer);
            $this->getJson('/api/reports/cashiers?period=today&station_id='.$otherStation->id)->assertOk()
                ->assertJsonPath('filters.stationId', $station->id)
                ->assertJsonCount(2, 'cashiers')->assertJsonPath('cashiers.0.cashier.id', $cashier->id)
                ->assertJsonPath('cashiers.0.seniorDiscountTotal', '0.00')->assertJsonPath('cashiers.1.seniorDiscountTotal', '0.00')
                ->assertJsonPath('cashiers.0.total', '50.00')->assertJsonPath('cashiers.1.total', '40.00');
        }

        $url = '/api/reports/cashiers?period=today';
        foreach ([
            [User::factory()->admin()->create(), $station->id],
            [User::factory()->manager()->create(['station_id' => $station->id]), $otherStation->id],
            [User::factory()->accounting()->create(['station_id' => $station->id]), $otherStation->id],
        ] as [$viewer, $requestedStation]) {
            Sanctum::actingAs($viewer);
            $stationUrl = $url.'&station_id='.$requestedStation;
            $this->getJson($stationUrl.'&cashier_id='.$miscOnlyCashier->id)->assertOk()
                ->assertJsonPath('filters.stationId', $station->id)
                ->assertJsonCount(1, 'cashiers')->assertJsonPath('cashiers.0.cashier.id', $miscOnlyCashier->id)
                ->assertJsonPath('cashiers.0.total', '40.00')
                ->assertJsonPath('cashierOptions.0.id', $cashier->id)->assertJsonPath('cashierOptions.1.id', $miscOnlyCashier->id)
                ->assertJsonCount(2, 'cashierOptions');
            $this->getJson($stationUrl.'&cashier_id='.$otherCashier->id)->assertOk()->assertJsonCount(0, 'cashiers');
        }

        Sanctum::actingAs($cashier);
        $this->getJson($url.'&cashier_id='.$miscOnlyCashier->id)->assertOk()->assertJsonCount(2, 'cashiers')
            ->assertJsonPath('cashierOptions', []);

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson($url)->assertOk()->assertJsonPath('cashiers', [])->assertJsonPath('cashierOptions', [])->assertJsonCount(2, 'stations');
        $this->getJson('/api/reports/cashiers?period=today&station_id='.$otherStation->id)->assertOk()
            ->assertJsonCount(1, 'cashiers')->assertJsonPath('cashiers.0.subtotal', '180.00')
            ->assertJsonPath('cashiers.0.seniorDiscountTotal', '15.00')->assertJsonPath('cashiers.0.total', '165.00');
        $this->getJson('/api/reports/cashiers/'.$cashier->id.'?period=today&station_id='.$station->id)->assertNotFound();
    }

    public function test_misc_order_keeps_its_station_snapshot_after_cashier_transfer(): void
    {
        [$station, $cashier, , $otherStation] = $this->context();
        $misc = $this->misc($station, $cashier, '80.00', 'REF-1');
        $cashier->update(['station_id' => $otherStation->id]);
        $this->assertDatabaseHas('orders', ['id' => $misc->id, 'station_id' => $station->id, 'transaction_type' => 'MISC']);

        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $station->id]));
        $this->getJson('/api/misc-orders?search=REF-1')->assertOk()->assertJsonPath('data.0.station.id', $station->id);
        $this->getJson('/api/misc-orders/'.$misc->id)->assertOk()->assertJsonPath('order.station.id', $station->id);
        $this->getJson('/api/reports/cashiers')->assertOk()->assertJsonPath('cashiers.0.total', '80.00');
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $otherStation->id]));
        $this->getJson('/api/reports/cashiers')->assertOk()->assertJsonCount(0, 'cashiers');
    }

    public function test_costing_filters_by_recorded_station_cashier_and_manila_period(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 10:00:00', 'Asia/Manila'));
        [$station, $historical, $active, $otherStation, $foreignCashier] = $this->context();
        $first = $this->order($station, $historical, 'cash', '50.00', 'FIRST-PRICE', '2.00', '25.00');
        $first->update(['ordered_at' => '2026-11-15 16:00:00', 'status' => 'PARTIALLY_VOIDED']);
        $line = $first->orderItems()->firstOrFail();
        OrderItemVoid::query()->create(['order_id' => $first->id, 'order_item_id' => $line->id, 'quantity' => '0.50', 'amount' => '12.50', 'reason' => 'Test void', 'voided_by_id' => $historical->id, 'voided_at' => now()]);
        $second = $this->misc($station, $historical, '30.00', 'SECOND-PRICE', 'credit');
        $second->orderItems()->update(['item_id' => $line->item_id, 'item_code' => $line->item_code, 'item_name' => $line->item_name]);
        Item::query()->findOrFail($line->item_id)->update(['item_code' => 'RENAMED', 'name' => 'Renamed Product', 'units_backup' => 'kg', 'is_active' => false]);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $line->item_id, 'amount' => '80.00', 'is_active' => true]);
        $this->misc($station, $historical, '99.00', 'PREVIOUS-DATE')
            ->update(['ordered_at' => '2026-11-15 15:59:59']);
        $this->order($otherStation, $historical, 'cash', '70.00', 'TRANSFER-SALE', '1.00', '70.00');
        $this->order($otherStation, $foreignCashier, 'cash', '90.00', 'FOREIGN-SALE', '1.00', '90.00');
        $this->misc($station, $active, '20.00', 'CASH-ONLY');
        $historical->update(['station_id' => $otherStation->id, 'is_active' => false]);
        $costing = User::factory()->costing()->create(['station_id' => $station->id]);
        Sanctum::actingAs($costing);

        $url = '/api/reports/cashiers?period=custom&from=2026-11-16&to=2026-11-16&station_id='.$otherStation->id;
        $response = $this->getJson($url.'&cashier_id='.$historical->id)->assertOk()
            ->assertJsonPath('filters.stationId', $station->id)->assertJsonCount(1, 'stations')
            ->assertJsonCount(2, 'cashierOptions')->assertJsonPath('cashierOptions.0', ['id' => $historical->id, 'name' => $historical->name])
            ->assertJsonPath('cashierOptions.1.id', $active->id)
            ->assertJsonCount(1, 'cashiers')->assertJsonPath('cashiers.0.total', '67.50')->assertJsonCount(2, 'cashiers.0.items')
            ->assertJsonMissing(['itemCode' => 'FOREIGN-SALE'])->assertJsonMissing(['itemCode' => 'PREVIOUS-DATE']);
        $items = collect($response->json('cashiers.0.items'))->keyBy('unitPrice');
        $this->assertSame('1.50', $items['25.00']['quantity']);
        $this->assertSame('FIRST-PRICE', $items['30.00']['itemName']);
        $this->getJson($url.'&cashier_id='.$foreignCashier->id)->assertOk()->assertJsonCount(0, 'cashiers');
        $this->getJson($url.'&cashier_id='.$active->id)->assertOk()->assertJsonCount(1, 'cashiers')
            ->assertJsonPath('cashiers.0.total', '20.00')->assertJsonCount(1, 'cashiers.0.items');

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $otherStation->id]));
        $this->getJson($url.'&cashier_id='.$historical->id)->assertOk()->assertJsonPath('cashiers.0.total', '70.00');
        $costing->update(['station_id' => $otherStation->id]);
        Sanctum::actingAs($costing->fresh());
        $this->getJson($url.'&cashier_id='.$historical->id)->assertOk()->assertJsonPath('cashiers.0.total', '70.00');
        $this->assertDatabaseCount('orders', 6);
        $this->assertDatabaseCount('order_item_voids', 1);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_costing_report_does_not_expand_other_financial_permissions(): void
    {
        [$station, $cashier] = $this->context();
        $credit = $this->order($station, $cashier, 'credit', '25.00', 'CREDIT-ORDER', '1.00', '25.00');
        $this->getJson('/api/reports/cashiers')->assertUnauthorized();
        Sanctum::actingAs(User::factory()->production()->create(['station_id' => $station->id]));
        $this->getJson('/api/reports/cashiers')->assertForbidden();
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => null]));
        $this->getJson('/api/reports/cashiers?station_id='.$station->id)->assertConflict();
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        foreach (['accounting-dashboard', 'reports/sales', 'reports/sales/export', 'credit-monitoring', 'sale-remittances', 'or-transactions', 'misc-orders', 'users', 'pos/items'] as $path) {
            $this->getJson('/api/'.$path)->assertForbidden();
        }
        $this->postJson("/api/credit-orders/{$credit->id}/payments", [])->assertForbidden();
        $this->getJson('/api/daily-reading?date=2026-11-16')->assertOk();
    }

    /** @return array{Station, User, User, Station, User} */
    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main Gate', 'location' => 'CMU']);
        $otherStation = Station::query()->create(['name' => 'Second Gate', 'location' => 'CMU']);

        return [$station, User::factory()->endUser()->create(['name' => 'Cashier One', 'station_id' => $station->id]), User::factory()->endUser()->create(['name' => 'Cashier Two', 'station_id' => $station->id]), $otherStation, User::factory()->endUser()->create(['name' => 'Other Cashier', 'station_id' => $otherStation->id])];
    }

    private function order(Station $station, User $cashier, string $paymentMethod, string $total, string $code, string $quantity, string $price): Order
    {
        $item = Item::query()->create(['item_code' => $code, 'name' => $code, 'units_backup' => 'PCS', 'unit' => 'PCS', 'price' => $price]);
        $customerId = $paymentMethod === 'credit' ? Customer::query()->create(['name' => 'Credit Customer', 'address' => 'CMU'])->id : null;
        $order = Order::query()->create(['order_number' => uniqid('ORD'), 'or_number' => uniqid('OR#'), 'ordered_at' => now(), 'station_id' => $station->id, 'cashier_id' => $cashier->id, 'customer_id' => $customerId, 'payment_method' => $paymentMethod, 'status' => 'COMPLETED', 'subtotal_amount' => $total, 'discount_amount' => '0.00', 'tax_status_snapshot' => 'NON_VAT', 'vat_exempt_sales' => $total, 'total_amount' => $total, 'cash_received' => $paymentMethod === 'cash' ? $total : null, 'change_amount' => $paymentMethod === 'cash' ? '0.00' : null]);
        OrderItem::query()->create(['order_id' => $order->id, 'item_id' => $item->id, 'item_code' => $code, 'item_name' => $code, 'unit' => 'PCS', 'quantity' => $quantity, 'unit_price' => $price, 'subtotal' => $total]);

        return $order;
    }

    private function misc(Station $station, User $cashier, string $amount, string $reference, string $paymentMethod = 'cash'): Order
    {
        $order = $this->order($station, $cashier, $paymentMethod, $amount, 'MISC-'.$reference, '1.00', $amount);
        $order->update(['transaction_type' => 'MISC', 'misc_reference_number' => $reference, 'misc_payer_name' => 'Organization', 'misc_description' => 'Liquidation']);

        return $order;
    }
}
