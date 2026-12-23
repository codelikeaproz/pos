<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DailyReadingApiTest extends TestCase
{
    use RefreshDatabase;

    private const DATE = '2026-10-21';

    private int $sequence = 0;

    public function test_stakeholder_totals_and_misc_priority(): void
    {
        [$station, $cashier] = $this->station('Main');
        for ($i = 0; $i < 166; $i++) {
            $this->order($station, $cashier, $i === 165 ? '129.00' : '62.00');
        }
        $customer = $this->customer();
        for ($i = 0; $i < 20; $i++) {
            $this->order($station, $cashier, '267.50', ['payment_method' => 'credit', 'customer_id' => $customer->id]);
        }
        $this->order($station, $cashier, '300.00', ['transaction_type' => 'MISC']);
        $this->order($station, $cashier, '330.00', ['transaction_type' => 'MISC', 'payment_method' => 'credit', 'customer_id' => $customer->id]);
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));

        $reading = $this->getJson($this->url())->assertOk()->assertJsonPath('business_date', self::DATE)
            ->assertJsonPath('timezone', 'Asia/Manila')->assertJsonPath('station.id', $station->id)
            ->assertJsonPath('categories.0.transaction_count', 166)->assertJsonPath('categories.0.amount', '10359.00')
            ->assertJsonPath('categories.1.transaction_count', 20)->assertJsonPath('categories.1.amount', '5350.00')
            ->assertJsonPath('categories.2.transaction_count', 2)->assertJsonPath('categories.2.amount', '630.00')
            ->assertJsonPath('senior_discounts.amount', '0.00')->assertJsonPath('senior_discounts.transaction_count', 0)
            ->assertJsonPath('subtotal.amount', '16339.00')
            ->assertJsonPath('total.transaction_count', 188)->assertJsonPath('total.amount', '16339.00')->json();

        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        $this->getJson($this->url())->assertOk()->assertExactJson($reading);
        $this->postJson($this->url())->assertMethodNotAllowed();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson($this->url().'&station_id='.$station->id)->assertOk()->assertExactJson($reading);
    }

    public function test_discount_count_and_subtotal_reconcile_across_all_sale_types(): void
    {
        [$station, $cashier] = $this->station('Main');
        [$foreign, $foreignCashier] = $this->station('Other');
        $customer = $this->customer();
        for ($i = 0; $i < 166; $i++) {
            $this->order($station, $cashier, $i === 165 ? '129.00' : '62.00', [
                'discount_amount' => $i < 8 ? '37.50' : '0.00',
            ]);
        }
        for ($i = 0; $i < 20; $i++) {
            $this->order($station, $cashier, '267.50', [
                'payment_method' => 'credit', 'customer_id' => $customer->id,
                'discount_amount' => $i < 2 ? '35.00' : '0.00',
            ]);
        }
        $this->order($station, $cashier, '300.00', ['transaction_type' => 'MISC', 'discount_amount' => '7.50']);
        $this->order($station, $cashier, '330.00', [
            'transaction_type' => 'MISC', 'payment_method' => 'credit', 'customer_id' => $customer->id,
            'discount_amount' => '7.50',
        ]);
        $this->order($station, $cashier, '10.00', ['status' => 'VOIDED', 'discount_amount' => '100.00']);
        $this->order($foreign, $foreignCashier, '20.00', ['discount_amount' => '100.00']);
        $this->order($station, $cashier, '30.00', ['ordered_at' => '2026-10-22 08:00:00', 'discount_amount' => '100.00']);

        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        $this->getJson($this->url().'&station_id='.$foreign->id)->assertOk()
            ->assertJsonPath('categories.0.pre_discount_amount', '10659.00')
            ->assertJsonPath('categories.1.pre_discount_amount', '5420.00')
            ->assertJsonPath('categories.2.pre_discount_amount', '645.00')
            ->assertJsonPath('subtotal.transaction_count', 188)->assertJsonPath('subtotal.amount', '16724.00')
            ->assertJsonPath('senior_discounts.transaction_count', 12)->assertJsonPath('senior_discounts.amount', '385.00')
            ->assertJsonPath('total.transaction_count', 188)->assertJsonPath('total.amount', '16339.00');
    }

    public function test_manila_boundaries_station_authority_and_cashier_transfer(): void
    {
        [$first, $cashier] = $this->station('First');
        [$second, $otherCashier] = $this->station('Second');
        $this->order($first, $cashier, '90.00', ['ordered_at' => '2026-10-20 15:59:59']);
        $this->order($first, $cashier, '0.10', ['ordered_at' => '2026-10-20 16:00:00']);
        $this->order($first, $cashier, '0.20', ['ordered_at' => '2026-10-21 15:59:59']);
        $this->order($first, $cashier, '120.00', ['ordered_at' => '2026-10-21 16:00:00']);
        $this->order($second, $otherCashier, '15.25');
        $cashier->update(['station_id' => $second->id]);

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $first->id]));
        $this->getJson($this->url().'&station_id='.$second->id)->assertOk()
            ->assertJsonPath('station.id', $first->id)->assertJsonPath('total.transaction_count', 2)->assertJsonPath('total.amount', '0.30');
        $this->getJson('/api/daily-reading/stations')->assertForbidden();
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $first->id]));
        $this->getJson($this->url().'&station_id='.$second->id)->assertOk()
            ->assertJsonPath('station.id', $first->id)->assertJsonPath('total.amount', '0.30');
        $this->getJson('/api/daily-reading/stations')->assertForbidden();
        foreach ([UserRole::Accounting, UserRole::Costing, UserRole::Manager] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role, 'station_id' => $second->id]));
            $this->getJson($this->url().'&station_id='.$first->id)->assertOk()->assertJsonPath('station.id', $second->id)
                ->assertJsonPath('total.amount', '15.25');
            $this->getJson('/api/daily-reading/stations')->assertForbidden();
        }

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson($this->url())->assertUnprocessable()->assertJsonValidationErrors('station_id');
        $this->getJson($this->url().'&station_id=999999')->assertUnprocessable()->assertJsonValidationErrors('station_id');
        $this->getJson($this->url().'&station_id='.$first->id)->assertOk()->assertJsonPath('total.amount', '0.30');
        $this->getJson($this->url().'&station_id='.$second->id)->assertOk()->assertJsonPath('total.amount', '15.25');
        $this->getJson('/api/daily-reading/stations')->assertOk()->assertJsonCount(2, 'stations');
    }

    public function test_net_amounts_later_voids_and_sales_report_reconciliation(): void
    {
        [$station, $cashier] = $this->station('Main');
        $admin = User::factory()->admin()->create();
        $discounted = $this->order($station, $cashier, '150.00', [
            'subtotal_amount' => '170.00', 'discount_amount' => '20.00', 'cash_received' => '200.00', 'change_amount' => '50.00',
            'remitted_at' => '2026-10-21 08:00:00',
        ]);
        $partial = $this->order($station, $cashier, '500.00', ['status' => 'PARTIALLY_VOIDED']);
        $this->order($station, $cashier, '300.00', ['status' => 'VOIDED', 'voided_at' => '2026-10-22 08:00:00']);
        $item = Item::query()->create(['item_code' => 'TEST', 'name' => 'Current Name', 'units_backup' => 'pc', 'unit' => 'pc', 'is_active' => false]);
        $snapshot = ['item_id' => $item->id, 'item_code' => 'OLD', 'item_name' => 'Old Name', 'unit' => 'pc', 'quantity' => '2.00', 'unit_price' => '75.00', 'subtotal' => '150.00'];
        $discounted->orderItems()->create($snapshot);
        $discounted->orderItems()->create($snapshot);
        $line = $partial->orderItems()->create($snapshot);
        DB::table('order_item_voids')->insert([
            'order_id' => $partial->id, 'order_item_id' => $line->id, 'quantity' => '2.00', 'amount' => '150.00',
            'reason' => 'Later void', 'voided_by_id' => $admin->id, 'voided_at' => '2026-10-22 08:00:00',
        ]);
        Sanctum::actingAs($admin);
        $url = $this->url().'&station_id='.$station->id;
        $this->getJson($url)->assertOk()->assertJsonPath('total.amount', '500.00')->assertJsonPath('total.transaction_count', 2)
            ->assertJsonPath('subtotal.amount', '520.00')
            ->assertJsonPath('senior_discounts.transaction_count', 1)->assertJsonPath('senior_discounts.amount', '20.00');
        $this->getJson('/api/reports/sales?period=custom&from='.self::DATE.'&to='.self::DATE.'&station_id='.$station->id)
            ->assertOk()->assertJsonPath('summary.totalSales', '500.00')->assertJsonPath('summary.transactions', 3);
        $this->getJson('/api/daily-reading?date=2026-10-22&station_id='.$station->id)->assertOk()
            ->assertJsonCount(3, 'categories')->assertJsonPath('total.amount', '0.00')->assertJsonPath('total.transaction_count', 0);
        $report = $this->getJson($url)->assertOk()->assertJsonPath('total.amount', '500.00')->json();
        foreach ([UserRole::Accounting, UserRole::Costing, UserRole::Manager] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role, 'station_id' => $station->id]));
            $this->getJson($this->url())->assertOk()->assertExactJson($report);
        }
        $this->assertDatabaseCount('orders', 3);
        $this->assertDatabaseCount('order_items', 3);
        $this->assertDatabaseCount('order_item_voids', 1);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_credit_repayments_do_not_change_original_sales(): void
    {
        [$station, $cashier] = $this->station('Main');
        $order = $this->order($station, $cashier, '500.00', ['payment_method' => 'credit', 'customer_id' => $this->customer()->id]);
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $station->id]));
        $this->postJson("/api/credit-orders/{$order->id}/payments", ['amount' => '200.00', 'paid_at' => '2026-10-22 09:00:00'])->assertCreated();
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->getJson($this->url())->assertOk()->assertJsonPath('categories.1.amount', '500.00')->assertJsonPath('categories.1.transaction_count', 1);
        $this->getJson('/api/daily-reading?date=2026-10-22')->assertOk()->assertJsonPath('total.transaction_count', 0);
        $this->assertDatabaseCount('credit_payments', 1);
    }

    public function test_invalid_scope_dates_and_unclassified_sales_fail_explicitly(): void
    {
        [$station, $cashier] = $this->station('Main');
        $this->getJson($this->url())->assertUnauthorized();
        foreach ([UserRole::Production, UserRole::EndUser] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role, 'station_id' => $station->id]));
            $this->getJson($this->url())->assertForbidden();
        }
        foreach ([UserRole::Accounting, UserRole::Costing, UserRole::Manager] as $role) {
            Sanctum::actingAs(User::factory()->create(['role' => $role, 'station_id' => null]));
            $this->getJson($this->url().'&station_id='.$station->id)->assertConflict();
        }
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        foreach (['2026-02-30', '2999-01-01', 'yesterday'] as $date) {
            $this->getJson('/api/daily-reading?date='.$date)->assertUnprocessable()->assertJsonValidationErrors('date');
        }
        $this->order($station, $cashier, '100.00', ['payment_method' => 'unknown']);
        $this->getJson($this->url())->assertConflict();
    }

    public function test_custom_range_includes_both_manila_dates_and_rejects_invalid_ranges(): void
    {
        [$station, $cashier] = $this->station('Main');
        $this->order($station, $cashier, '10.00', ['ordered_at' => '2026-10-20 16:00:00']);
        $this->order($station, $cashier, '20.00', ['ordered_at' => '2026-10-22 15:59:59']);
        $this->order($station, $cashier, '90.00', ['ordered_at' => '2026-10-22 16:00:00']);
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));

        $this->getJson('/api/daily-reading?from=2026-10-21&to=2026-10-22')->assertOk()
            ->assertJsonPath('from', '2026-10-21')->assertJsonPath('to', '2026-10-22')
            ->assertJsonPath('total.transaction_count', 2)->assertJsonPath('total.amount', '30.00');
        $this->getJson('/api/daily-reading?from=2026-10-22&to=2026-10-21')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/api/daily-reading?from=2026-10-21')->assertUnprocessable()->assertJsonValidationErrors('to');
        $this->getJson('/api/daily-reading?from=2026-10-21&to=2999-01-01')->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    private function station(string $name): array
    {
        $station = Station::query()->create(['name' => $name, 'location' => $name]);

        return [$station, User::factory()->endUser()->create(['station_id' => $station->id])];
    }

    private function customer(): Customer
    {
        return Customer::query()->create(['name' => 'Report Customer', 'address' => 'CMU']);
    }

    private function order(Station $station, User $cashier, string $amount, array $attributes = []): Order
    {
        return Order::query()->create($attributes + [
            'order_number' => 'READING-'.++$this->sequence,
            'ordered_at' => self::DATE.' 08:00:00',
            'station_id' => $station->id,
            'cashier_id' => $cashier->id,
            'payment_method' => 'cash',
            'total_amount' => $amount,
        ]);
    }

    private function url(): string
    {
        return '/api/daily-reading?date='.self::DATE;
    }
}
