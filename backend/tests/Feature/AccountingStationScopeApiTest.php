<?php

namespace Tests\Feature;

use App\Models\Customer;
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

    public function test_financial_lists_details_remittance_and_export_use_own_station(): void
    {
        [$station, $other, $cashier, $accounting] = $this->context();
        $own = $this->order($station, $cashier, 'OWN-ORDER', '80.00');
        $foreign = $this->order($other, $cashier, 'FOREIGN-ORDER', '90.00', type: 'MISC');
        $cashier->update(['station_id' => $other->id]);
        $this->travelTo(Date::parse('2026-10-22 04:00:00 UTC'));
        Sanctum::actingAs($accounting);

        $filters = '?period=today&station_id='.$other->id;
        $this->getJson('/api/reports/sales'.$filters)->assertOk()->assertJsonPath('summary.totalSales', '80.00')
            ->assertJsonPath('stations.0.id', $station->id)->assertJsonCount(1, 'stations');
        $this->getJson('/api/reports/cashiers'.$filters)->assertOk()->assertJsonPath('filters.stationId', $station->id)
            ->assertJsonPath('cashiers.0.cashier.id', $cashier->id)->assertJsonPath('cashiers.0.total', '80.00')
            ->assertJsonCount(1, 'stations');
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
            $this->assertContains(['Total Sales', 80], $rows);
            $this->assertContains(['Transactions', 1], $rows);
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
