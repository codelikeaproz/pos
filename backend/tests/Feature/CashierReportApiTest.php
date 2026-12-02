<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemVoid;
use App\Models\Station;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CashierReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_groups_net_items_by_cashier_and_uses_actual_discounted_total(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-16 10:00:00', 'Asia/Manila'));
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

        Sanctum::actingAs(User::factory()->admin()->create());
        $response = $this->getJson('/api/reports/cashiers?period=today&station_id='.$station->id)->assertOk();
        $response->assertJsonCount(2, 'cashiers')
            ->assertJsonPath('cashiers.0.cashier.name', 'Cashier One')
            ->assertJsonPath('cashiers.0.total', '150.00')
            ->assertJsonPath('cashiers.0.items.0.itemCode', 'ITEM-1')
            ->assertJsonPath('cashiers.0.items.0.quantity', '2.00')
            ->assertJsonPath('cashiers.0.items.0.unitPrice', '50.00')
            ->assertJsonPath('cashiers.0.items.0.amount', '100.00')
            ->assertJsonPath('cashiers.0.items.1.itemCode', 'ITEM-2')
            ->assertJsonPath('cashiers.1.cashier.name', 'Cashier Two')
            ->assertJsonPath('cashiers.1.total', '150.00')
            ->assertJsonPath('cashiers.1.items.0.quantity', '1.50')
            ->assertJsonPath('cashiers.1.items.0.amount', '150.00')
            ->assertJsonMissingPath('cashiers.0.miscPayments');
    }

    public function test_cashier_is_scoped_to_assigned_station_and_misc_only_activity_is_excluded(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-16 10:00:00', 'Asia/Manila'));
        [$station, $cashier, $miscOnlyCashier, $otherStation, $otherCashier] = $this->context();
        $this->order($station, $cashier, 'cash', '25.00', 'OWN-ITEM', '1.00', '25.00');
        $this->order($otherStation, $otherCashier, 'cash', '90.00', 'OTHER-ITEM', '1.00', '90.00');
        $this->misc($station, $cashier, '25.00', 'OWN');
        $this->misc($station, $miscOnlyCashier, '40.00', 'MISC-ONLY');
        $this->misc($otherStation, $otherCashier, '90.00', 'OTHER');

        Sanctum::actingAs($cashier);
        $this->getJson('/api/reports/cashiers?period=today&station_id='.$otherStation->id)->assertOk()
            ->assertJsonCount(1, 'cashiers')->assertJsonPath('cashiers.0.cashier.id', $cashier->id)
            ->assertJsonPath('cashiers.0.total', '25.00');

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/reports/cashiers?period=today')->assertOk()->assertJsonPath('cashiers', [])->assertJsonCount(2, 'stations');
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

    private function misc(Station $station, User $cashier, string $amount, string $reference): Order
    {
        $order = $this->order($station, $cashier, 'cash', $amount, 'MISC-'.$reference, '1.00', $amount);
        $order->update(['transaction_type' => 'MISC', 'misc_reference_number' => $reference, 'misc_payer_name' => 'Organization', 'misc_description' => 'Liquidation']);

        return $order;
    }
}
