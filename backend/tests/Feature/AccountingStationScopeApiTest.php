<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Laravel\Sanctum\Sanctum;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

class AccountingStationScopeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_reconciles_four_kpis_across_two_stations(): void
    {
        [$a, $b, $cashier, $accounting] = $this->context();
        $admin = User::factory()->admin()->create();
        $shared = Customer::query()->create(['name' => 'Shared', 'address' => 'CMU']);
        $miscCustomer = Customer::query()->create(['name' => 'Misc', 'address' => 'CMU']);
        $settled = Customer::query()->create(['name' => 'Settled', 'address' => 'CMU']);
        $this->travelTo(Date::parse('2026-10-22 04:00:00 UTC'));
        Sanctum::actingAs($admin);

        $this->order($a, $cashier, 'UNPAID', '500.01', $shared);
        $partialCredit = $this->order($a, $cashier, 'PARTIAL', '300.00', $shared);
        $paid = $this->order($a, $cashier, 'PAID', '200.00', $settled);
        $this->order($a, $cashier, 'MISC-CREDIT', '25.09', $miscCustomer, 'MISC');
        $this->order($a, $cashier, 'VOID-CREDIT', '800.00', $settled)->update(['status' => 'VOIDED']);
        $foreign = $this->order($b, $cashier, 'FOREIGN-CREDIT', '90.10', $shared);
        foreach ([
            [$partialCredit, '10.04', '2026-09-30 23:59:59'],
            [$partialCredit, '20.02', '2026-10-01 00:00:00'],
            [$partialCredit, '30.03', '2026-10-21 23:59:59'],
            [$partialCredit, '39.91', '2026-10-22 00:00:00'],
            [$paid, '200.00', '2026-10-03 10:00:00'],
            [$foreign, '15.05', '2026-10-22 10:00:00'],
        ] as [$order, $amount, $paidAt]) {
            $this->postJson("/api/credit-orders/{$order->id}/payments", ['amount' => $amount, 'paid_at' => $paidAt])->assertCreated();
        }

        $olderCash = $this->order($a, $cashier, 'CASH', '500.00');
        $olderCash->update(['ordered_at' => '2026-09-14 00:00:00']);
        $this->order($a, $cashier, 'CASH-MISC', '200.00', type: 'MISC');
        $this->order($a, $cashier, 'VOID-CASH', '250.00')->update(['status' => 'VOIDED']);
        $this->order($a, $cashier, 'REMITTED', '600.00')->update(['remitted_at' => now(), 'remitted_by_id' => $admin->id]);
        $this->order($b, $cashier, 'FOREIGN-CASH', '76.54');
        $partialCash = $this->order($a, $cashier, 'PARTIAL-CASH', '400.00');
        $item = Item::query()->create(['item_code' => 'KPI', 'name' => 'Test Item', 'unit' => 'pc', 'units_backup' => 'pc']);
        $line = $partialCash->orderItems()->create(['item_id' => $item->id, 'item_code' => 'KPI', 'item_name' => 'Test Item', 'unit' => 'pc', 'quantity' => '4.00', 'unit_price' => '100.00', 'subtotal' => '400.00']);
        $partialCash->itemVoids()->create(['order_item_id' => $line->id, 'quantity' => '1.00', 'amount' => '100.00', 'reason' => 'Returned', 'voided_by_id' => $cashier->id, 'voided_at' => now()]);
        $partialCash->update(['status' => 'PARTIALLY_VOIDED']);

        Sanctum::actingAs($accounting);
        $this->getJson('/api/accounting-dashboard?station_id='.$b->id)->assertOk()
            ->assertJsonPath('summary.outstandingReceivables', '725.10')
            ->assertJsonPath('summary.collectionsToday', '39.91')
            ->assertJsonPath('summary.collectionsThisMonth', '289.96')
            ->assertJsonPath('summary.customersWithOutstandingBalance', 2)
            ->assertJsonPath('summary.unremittedCashSales', '1000.00');

        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $b->id]));
        $this->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.outstandingReceivables', '75.05')
            ->assertJsonPath('summary.collectionsToday', '15.05')
            ->assertJsonPath('summary.collectionsThisMonth', '15.05')
            ->assertJsonPath('summary.customersWithOutstandingBalance', 1)
            ->assertJsonPath('summary.unremittedCashSales', '76.54');

        Sanctum::actingAs($admin);
        $this->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.outstandingReceivables', '800.15')
            ->assertJsonPath('summary.customersWithOutstandingBalance', 2)
            ->assertJsonPath('summary.unremittedCashSales', '1076.54');
        $this->assertDatabaseCount('orders', 12);
        $this->assertDatabaseCount('credit_payments', 6);
        $this->assertDatabaseCount('order_item_voids', 1);
        $this->assertNull($partialCash->fresh()->remitted_at);
    }

    public function test_dashboard_returns_real_zero_totals_and_rejects_other_roles(): void
    {
        [$station, , $cashier, $accounting] = $this->context();
        $this->getJson('/api/accounting-dashboard')->assertUnauthorized();
        foreach ([$cashier, User::factory()->manager()->create(['station_id' => $station->id]), User::factory()->costing()->create(['station_id' => $station->id]), User::factory()->production()->create(['station_id' => $station->id])] as $user) {
            Sanctum::actingAs($user);
            $this->getJson('/api/accounting-dashboard')->assertForbidden();
        }

        Sanctum::actingAs($accounting);
        $this->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.outstandingReceivables', '0.00')
            ->assertJsonPath('summary.collectionsToday', '0.00')
            ->assertJsonPath('summary.collectionsThisMonth', '0.00')
            ->assertJsonPath('summary.customersWithOutstandingBalance', 0)
            ->assertJsonPath('summary.unremittedCashSales', '0.00');
    }

    public function test_dashboard_and_shared_customer_financials_stay_at_the_recorded_station(): void
    {
        [$station, $other, $cashier, $accounting] = $this->context();
        $customer = Customer::query()->create(['name' => 'Shared Customer', 'address' => 'CMU', 'credit_limit' => '500.00']);
        $own = $this->order($station, $cashier, 'OWN-CREDIT', '300.00', $customer);
        $foreign = $this->order($other, $cashier, 'FOREIGN-CREDIT', '100.00', $customer);
        $this->order($station, $cashier, 'OWN-MISC', '15.00', type: 'MISC');
        $this->order($other, $cashier, 'FOREIGN-MISC', '45.00', type: 'MISC');
        $cashier->update(['station_id' => $other->id]);
        $this->travelTo(Date::parse('2026-10-22 04:00:00 UTC'));
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson("/api/credit-orders/{$foreign->id}/payments", ['amount' => '25.00', 'paid_at' => '2026-10-22 09:00:00'])->assertCreated();
        Sanctum::actingAs($accounting);
        $this->getJson('/api/accounting-dashboard?station_id='.$other->id)->assertOk()
            ->assertJsonPath('summary.totalCreditSales', '300.00')
            ->assertJsonPath('summary.unpaidCredit', '300.00')
            ->assertJsonPath('summary.collectionsToday', '0.00')
            ->assertJsonPath('summary.miscCollectionsToday', '15.00');
        $this->getJson('/api/customers?search=Shared')->assertOk()
            ->assertJsonPath('data.0.outstandingBalance', '300.00')->assertJsonPath('data.0.availableCredit', null);
        $this->getJson('/api/credit-monitoring?search=Shared&station_id='.$other->id)->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own->id)->assertJsonPath('totalOutstanding', '300.00');
        $this->getJson("/api/credit-orders/{$foreign->id}")->assertNotFound();
        $this->postJson("/api/credit-orders/{$foreign->id}/payments", ['amount' => '5.00', 'paid_at' => '2026-10-22 09:00:00'])->assertNotFound();
        $this->postJson("/api/credit-orders/{$own->id}/payments", ['amount' => '301.00', 'paid_at' => '2026-10-22 09:00:00'])->assertConflict();
        $this->postJson("/api/credit-orders/{$own->id}/payments", ['amount' => '50.00', 'paid_at' => '2026-10-22 09:00:00'])->assertCreated()
            ->assertJsonPath('order.outstandingBalance', '250.00')->assertJsonCount(1, 'order.payments');
        $this->patchJson("/api/customers/{$customer->id}/status", ['is_active' => false])->assertOk()
            ->assertJsonPath('customer.outstandingBalance', '250.00')->assertJsonPath('customer.availableCredit', null);
        $this->assertDatabaseCount('credit_payments', 2);

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/accounting-dashboard')->assertOk()->assertJsonPath('summary.totalCreditSales', '400.00')
            ->assertJsonPath('summary.collectionsToday', '75.00');
        $this->getJson('/api/customers?search=Shared')->assertOk()
            ->assertJsonPath('data.0.outstandingBalance', '325.00')->assertJsonPath('data.0.availableCredit', '175.00');
    }

    public function test_credit_print_uses_recorded_stations_and_authorized_filters(): void
    {
        [$station, $other, $cashier, $accounting] = $this->context();
        $customer = Customer::query()->create(['name' => 'Print Customer', 'address' => 'CMU', 'credit_limit' => '500.00']);
        $own = $this->order($station, $cashier, 'PRINT-LOCAL', '300.00', $customer);
        $own->update(['or_number' => 'OR#20261209000001']);
        $this->order($other, $cashier, 'PRINT-FOREIGN', '100.00', $customer);
        $cashier->update(['station_id' => $other->id]);
        $endpoint = '/api/credit-monitoring/print';

        Sanctum::actingAs(User::factory()->admin()->create());
        $admin = $this->getJson($endpoint.'?per_page=1&from_date=2026-01-01&to_date=2026-12-31')->assertOk()->assertJsonCount(2, 'rows')
            ->assertJsonPath('stationName', 'All Stations')->assertJsonPath('fromDate', '2026-01-01')->assertJsonPath('toDate', '2026-12-31')
            ->assertJsonPath('totalOutstanding', '400.00');
        $this->assertEqualsCanonicalizing([$station->name, $other->name], array_column($admin->json('rows'), 'stationName'));
        $this->getJson($endpoint.'?search=PRINT-LOCAL')->assertOk()->assertJsonCount(1, 'rows')
            ->assertJsonPath('rows.0.orNumber', 'OR#20261209000001')->assertJsonMissingPath('rows.0.orderNumber');

        foreach ([$accounting, User::factory()->manager()->create(['station_id' => $station->id])] as $actor) {
            Sanctum::actingAs($actor);
            $this->getJson($endpoint.'?station_id='.$other->id.'&stationName=Spoofed')
                ->assertOk()->assertJsonCount(1, 'rows')
                ->assertJsonPath('stationName', $station->name)
                ->assertJsonPath('fromDate', null)->assertJsonPath('toDate', null)
                ->assertJsonPath('rows.0.stationName', $station->name)
                ->assertJsonPath('rows.0.totalAmount', '300.00')
                ->assertJsonPath('rows.0.totalPaid', '0.00')
                ->assertJsonPath('rows.0.outstandingBalance', '300.00')
                ->assertJsonPath('totalOutstanding', '300.00');
        }

        Sanctum::actingAs($cashier);
        $this->getJson($endpoint)->assertForbidden();
    }

    public function test_financial_lists_details_remittance_and_export_use_own_station(): void
    {
        [$station, $other, $cashier, $accounting] = $this->context();
        $own = $this->order($station, $cashier, 'OWN-ORDER', '80.00');
        $foreign = $this->order($other, $cashier, 'FOREIGN-ORDER', '90.00', type: 'MISC');
        $product = Item::query()->create(['item_code' => 'REPORT', 'name' => 'Report Product', 'units_backup' => 'pc', 'unit' => 'pc']);
        foreach ([[$own, '80.00'], [$foreign, '90.00']] as [$order, $amount]) {
            $order->orderItems()->create([
                'item_id' => $product->id, 'item_code' => $product->item_code, 'item_name' => $product->name,
                'unit' => 'pc', 'quantity' => '1.00', 'unit_price' => $amount, 'subtotal' => $amount,
            ]);
        }
        $cashier->update(['station_id' => $other->id]);
        $this->travelTo(Date::parse('2026-10-22 04:00:00 UTC'));
        Sanctum::actingAs($accounting);

        $filters = '?period=today&station_id='.$other->id;
        $this->getJson('/api/reports/sales'.$filters)->assertOk()->assertJsonPath('summary.totalSales', '80.00')
            ->assertJsonPath('stations.0.id', $station->id)->assertJsonCount(1, 'stations');
        $this->getJson('/api/reports/cashiers'.$filters)->assertOk()->assertJsonPath('filters.stationId', $station->id)
            ->assertJsonPath('cashiers.0.cashier.id', $cashier->id)->assertJsonPath('cashiers.0.total', '80.00')
            ->assertJsonCount(1, 'cashiers.0.items')->assertJsonPath('cashiers.0.items.0.unitPrice', '80.00')->assertJsonCount(1, 'stations');
        $this->getJson('/api/or-transactions?station_id='.$other->id)->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/misc-orders?station_id='.$other->id)->assertOk()->assertJsonPath('meta.total', 0);
        foreach (['or-transactions', 'misc-orders', 'reports/sales'] as $path) {
            $this->getJson("/api/{$path}/{$foreign->id}")->assertNotFound();
        }
        $this->getJson('/api/sale-remittances')->assertOk()->assertJsonPath('meta.total', 1);
        $this->postJson('/api/sale-remittances', ['order_ids' => [$own->id, $foreign->id]])->assertNotFound();
        $this->assertNull($own->fresh()->remitted_at);
        $this->assertNull($foreign->fresh()->remitted_at);

        $response = $this->get('/api/reports/sales/export'.$filters)->assertOk();
        $file = $response->baseResponse->getFile()->getPathname();
        $reader = new Reader;
        $reader->open($file);
        try {
            $rows = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = array_map(fn ($cell) => $cell->getValue(), $row->getCells());
                }
            }
            $this->assertContains(['Sales Before Refunds', 80], $rows);
            $this->assertContains(['Total Net Sales (1 transaction)', 80], $rows);
            $this->assertStringNotContainsString('FOREIGN-ORDER', json_encode($rows));
            $this->assertStringNotContainsString('Foreign Station', json_encode($rows));
        } finally {
            $reader->close();
            unlink($file);
        }
    }

    public function test_missing_station_cannot_fall_back_to_global_financial_access(): void
    {
        [$station, , $cashier, $accounting] = $this->context();
        $order = $this->order($station, $cashier, 'OWN', '80.00', Customer::query()->create(['name' => 'Customer', 'address' => 'CMU']));
        $accounting->update(['station_id' => null]);
        Sanctum::actingAs($accounting);
        foreach (['accounting-dashboard', 'customers', 'credit-monitoring', "credit-orders/{$order->id}", 'reports/sales', 'reports/sales/export', 'reports/cashiers', 'or-transactions', 'misc-orders', 'sale-remittances'] as $path) {
            $this->getJson('/api/'.$path)->assertConflict();
        }
        $this->postJson("/api/credit-orders/{$order->id}/payments", ['amount' => '5.00', 'paid_at' => '2026-10-22 09:00:00'])->assertConflict();
        $this->assertDatabaseCount('credit_payments', 0);
    }

    public function test_manager_settles_own_station_credit_and_misc_without_changing_sales_or_inventory(): void
    {
        [$station, $other, $cashier, $accounting] = $this->context();
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $customer = Customer::query()->create(['name' => 'Shared Customer', 'address' => 'CMU', 'credit_limit' => '500.00']);
        $sale = $this->order($station, $cashier, 'OWN-CREDIT', '300.00', $customer);
        $misc = $this->order($station, $cashier, 'OWN-CREDIT-MISC', '80.00', $customer, 'MISC');
        $foreign = $this->order($other, $cashier, 'FOREIGN-CREDIT', '100.00', $customer);
        $cash = $this->order($station, $cashier, 'OWN-CASH', '35.00');
        $item = Item::query()->create(['item_code' => 'CREDIT-ITEM', 'name' => 'Bread', 'units_backup' => 'pc', 'unit' => 'pc']);
        foreach ([$sale, $misc, $cash] as $order) {
            $order->orderItems()->create([
                'item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name,
                'unit' => 'pc', 'quantity' => '1.00', 'unit_price' => $order->total_amount, 'subtotal' => $order->total_amount,
            ]);
        }
        $cashier->update(['station_id' => $other->id]);
        $this->travelTo(Date::parse('2026-10-22 04:00:00 UTC'));
        $payload = ['amount' => '150.00', 'paid_at' => '2026-10-22 09:00:00', 'recorded_by_id' => $accounting->id];
        $routes = [
            '/api/reports/sales?period=today' => 'summary',
            '/api/reports/cashiers?period=today' => 'cashiers',
            '/api/sale-remittances' => 'data',
            '/api/dashboard?period=today' => 'summary',
        ];
        Sanctum::actingAs($manager);
        $before = [];
        foreach ($routes as $path => $key) {
            $before[$path] = $this->getJson($path)->assertOk()->json($key);
            $this->assertNotNull($before[$path]);
        }
        $this->getJson("/api/credit-monitoring?station_id={$other->id}&per_page=10")->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonPath('totalOutstanding', '380.00');
        $this->getJson("/api/credit-orders/{$foreign->id}")->assertNotFound();
        $this->postJson("/api/credit-orders/{$foreign->id}/payments", $payload)->assertNotFound();
        $this->getJson('/api/customers')->assertOk()->assertJsonPath('data.0.outstandingBalance', '380.00')
            ->assertJsonPath('data.0.availableCredit', null);
        $this->getJson('/api/pos/customers')->assertOk()->assertJsonPath('data.0.availableCredit', '20.00')
            ->assertJsonMissingPath('data.0.outstandingBalance');

        $payment = $this->postJson("/api/credit-orders/{$sale->id}/payments", $payload)->assertCreated()
            ->assertJsonPath('order.status', 'PARTIALLY_PAID')->assertJsonPath('order.outstandingBalance', '150.00')
            ->assertJsonPath('order.cashier.id', $cashier->id)->assertJsonPath('order.payments.0.recordedBy.id', $manager->id)
            ->assertJsonPath('order.payments.0.paidAt', '2026-10-22T01:00:00.000000Z')->json('order.payments.0');
        $this->assertMatchesRegularExpression('/^PAY20261022\d{6}$/', $payment['paymentNumber']);
        $this->getJson('/api/customers')->assertOk()->assertJsonPath('data.0.outstandingBalance', '230.00');
        $this->getJson('/api/pos/customers')->assertOk()->assertJsonPath('data.0.availableCredit', '170.00');
        $this->patchJson("/api/customers/{$customer->id}/status", ['is_active' => false])->assertOk();
        $this->getJson('/api/pos/customers')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson("/api/credit-orders/{$sale->id}/payments", $payload)->assertCreated()
            ->assertJsonPath('order.status', 'PAID')->assertJsonPath('order.outstandingBalance', '0.00');
        $this->postJson("/api/credit-orders/{$sale->id}/payments", $payload)->assertConflict();
        $this->postJson("/api/credit-orders/{$misc->id}/payments", [...$payload, 'amount' => '80.00'])->assertCreated()
            ->assertJsonPath('order.transactionType', 'MISC')->assertJsonPath('order.status', 'PAID');
        $this->assertDatabaseCount('orders', 4);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseCount('credit_payments', 3);
        foreach ($routes as $path => $key) {
            $this->assertSame($before[$path], $this->getJson($path)->assertOk()->json($key));
        }
        $this->postJson('/api/sale-remittances', ['order_ids' => [$sale->id]])->assertConflict();
        $this->assertDatabaseHas('orders', ['id' => $sale->id, 'total_amount' => '300.00', 'cashier_id' => $cashier->id, 'remitted_at' => null]);

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->patchJson("/api/users/{$manager->id}/status", ['is_active' => false])->assertOk();
        Sanctum::actingAs($accounting);
        $this->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.collectionsToday', '380.00')->assertJsonPath('summary.outstandingReceivables', '0.00')
            ->assertJsonPath('summary.unremittedCashSales', '35.00');
        $history = $this->getJson("/api/credit-orders/{$sale->id}")->assertOk()->json('order.payments');
        $this->assertContains($payment, $history);
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $other->id]));
        $this->getJson('/api/accounting-dashboard')->assertOk()
            ->assertJsonPath('summary.collectionsToday', '0.00')->assertJsonPath('summary.outstandingReceivables', '100.00');
    }

    public function test_credit_payment_validates_amount_station_status_and_role_before_writing(): void
    {
        [$station, , $cashier] = $this->context();
        $customer = Customer::query()->create(['name' => 'Customer', 'address' => 'CMU']);
        $sale = $this->order($station, $cashier, 'PAYABLE', '100.00', $customer);
        $voided = $this->order($station, $cashier, 'VOIDED', '50.00', $customer);
        $voided->update(['status' => 'VOIDED']);
        $cash = $this->order($station, $cashier, 'CASH', '100.00');
        $url = "/api/credit-orders/{$sale->id}/payments";
        $payload = ['amount' => '100.00', 'paid_at' => '2026-10-22 09:00:00'];

        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        foreach (['00.00', '-1', '1.001', 'garbage'] as $amount) {
            $this->postJson($url, [...$payload, 'amount' => $amount])->assertUnprocessable()->assertJsonValidationErrors('amount');
        }
        $this->postJson($url, [...$payload, 'amount' => '100.01'])->assertConflict();
        $this->postJson("/api/credit-orders/{$voided->id}/payments", $payload)->assertConflict();
        $this->postJson("/api/credit-orders/{$cash->id}/payments", $payload)->assertNotFound();
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => null]));
        $this->postJson($url, $payload)->assertConflict();
        $this->getJson('/api/pos/customers')->assertConflict();
        foreach ([$cashier, User::factory()->production()->create(['station_id' => $station->id]), User::factory()->costing()->create(['station_id' => $station->id])] as $user) {
            Sanctum::actingAs($user);
            $this->postJson($url, $payload)->assertForbidden();
        }
        $this->assertDatabaseCount('credit_payments', 0);
    }

    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Own Station', 'location' => 'CMU']);
        $other = Station::query()->create(['name' => 'Foreign Station', 'location' => 'CMU']);

        return [$station, $other, User::factory()->endUser()->create(['station_id' => $station->id]), User::factory()->accounting()->create(['station_id' => $station->id])];
    }

    private function order(Station $station, User $cashier, string $number, string $amount, ?Customer $customer = null, string $type = 'SALE'): Order
    {
        return Order::query()->create([
            'order_number' => $number, 'ordered_at' => '2026-10-22 01:00:00',
            'station_id' => $station->id, 'cashier_id' => $cashier->id, 'customer_id' => $customer?->id,
            'payment_method' => $customer ? 'credit' : 'cash', 'total_amount' => $amount, 'transaction_type' => $type,
        ]);
    }
}
