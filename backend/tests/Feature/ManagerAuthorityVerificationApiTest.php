<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\Price;
use App\Models\Spoilage;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ManagerAuthorityVerificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_station_transfer_revokes_the_manager_session_without_changing_historical_attribution(): void
    {
        [$station, $other, $manager, $order] = $this->fixture();
        $oldSession = $manager->createToken('pos-desktop')->plainTextToken;
        $admin = User::factory()->admin()->create();
        $adminSession = $admin->createToken('pos-desktop')->plainTextToken;

        $this->withToken($oldSession)->getJson("/api/orders/{$order->id}")->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($adminSession)->putJson("/api/users/{$manager->id}", [
            'name' => $manager->name, 'email' => $manager->email, 'role' => 'manager',
            'sex' => $manager->sex, 'station_id' => $other->id,
        ])->assertOk()->assertJsonPath('user.station.id', $other->id);

        $this->app['auth']->forgetGuards();
        $this->withToken($oldSession)->getJson('/api/current-user')->assertUnauthorized();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'station_id' => $station->id, 'cashier_id' => $manager->id]);
        $token = $this->postJson('/api/login', ['email' => $manager->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.station.id', $other->id)->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson("/api/orders/{$order->id}")->assertNotFound();
    }

    public function test_mutations_stop_when_the_authenticated_manager_assignment_changes_before_writing(): void
    {
        [$station, $other, $manager, $order, $item, $balance] = $this->fixture();
        $staff = User::factory()->endUser()->create(['station_id' => $station->id]);
        $customer = Customer::query()->create(['name' => 'Existing Customer', 'address' => 'CMU']);
        Sanctum::actingAs($manager);
        User::query()->whereKey($manager->id)->update(['station_id' => $other->id]);

        $user = ['name' => 'New Staff', 'email' => 'new-staff@example.test', 'role' => 'cashier', 'sex' => 'male'];
        $this->postJson('/api/users', [...$user, 'password' => 'another-safe-password', 'password_confirmation' => 'another-safe-password'])->assertConflict();
        $this->putJson("/api/users/{$staff->id}", [...$user, 'email' => $staff->email])->assertConflict();
        $this->patchJson("/api/users/{$staff->id}/status", ['is_active' => false])->assertConflict();
        $profile = ['first_name' => 'Changed', 'last_name' => 'Customer', 'address' => 'CMU'];
        $this->postJson('/api/customers', $profile)->assertConflict();
        $this->putJson("/api/customers/{$customer->id}", $profile)->assertConflict();
        $this->patchJson("/api/customers/{$customer->id}/status", ['is_active' => false])->assertConflict();
        $this->postJson('/api/pos/checkout', [
            'items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '15.00']],
            'paymentMethod' => 'cash', 'cashReceived' => '15.00',
        ])->assertConflict();
        $this->postJson("/api/orders/{$order->id}/void", ['reason' => 'Station changed'])->assertConflict();
        $this->postJson('/api/spoilages', ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => '1.00']]])->assertConflict();
        $this->postJson('/api/sale-remittances', ['order_ids' => [$order->id]])->assertConflict();

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('spoilages', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertSame('5.00', $balance->fresh()->quantity);
        $this->assertSame('COMPLETED', $order->fresh()->status);
        $this->assertNull($order->fresh()->remitted_at);
        $this->assertTrue($staff->fresh()->is_active);
        $this->assertTrue($customer->fresh()->is_active);
        $this->assertSame($staff->name, $staff->fresh()->name);
        $this->assertSame('Existing Customer', $customer->fresh()->display_name);
        $this->assertDatabaseMissing('users', ['email' => $user['email']]);
    }

    public function test_unassigned_manager_gets_an_assignment_conflict_for_direct_spoilage_and_void_operations(): void
    {
        [$station, , $manager, $order] = $this->fixture();
        $spoilage = Spoilage::query()->create([
            'spoilage_number' => 'SPL-OP', 'station_id' => $station->id,
            'recorded_by_id' => $manager->id, 'spoiled_at' => now(),
        ]);
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => null]));
        $this->getJson("/api/spoilages/{$spoilage->id}")->assertConflict();
        $this->postJson("/api/orders/{$order->id}/void", ['reason' => 'No Station'])->assertConflict();
    }

    public function test_station_reports_return_only_the_assigned_station_and_leave_operational_rows_unchanged(): void
    {
        [$station, $other, $manager, $own, $item] = $this->fixture();
        $otherManager = User::factory()->manager()->create(['station_id' => $other->id]);
        $foreign = Order::query()->create([
            'order_number' => 'FOREIGN-CASH', 'ordered_at' => now(), 'station_id' => $other->id,
            'cashier_id' => $otherManager->id, 'payment_method' => 'cash', 'total_amount' => '912.00',
        ]);
        foreach ([$own, $foreign] as $sale) {
            $sale->orderItems()->create([
                'item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name, 'unit' => 'pc',
                'quantity' => '1.00', 'unit_price' => $sale->total_amount, 'subtotal' => $sale->total_amount,
            ]);
        }
        $tables = ['orders', 'order_items', 'credit_payments', 'prices', 'station_items', 'inventory_movements',
            'item_deliveries', 'item_delivery_items', 'customers', 'spoilages'];
        $actualRows = fn () => collect($tables)->mapWithKeys(fn ($table) => [$table => DB::table($table)->orderBy('id')->get()->toJson()])->all();
        $before = $actualRows();
        $date = now('Asia/Manila')->toDateString();
        foreach ([[$manager, $station, $other, $own, $foreign], [$otherManager, $other, $station, $foreign, $own]] as [$actor, $assigned, $outside, $sale, $denied]) {
            Sanctum::actingAs($actor);
            $filter = 'station_id='.$outside->id;
            $this->getJson('/api/dashboard?'.$filter)->assertOk()
                ->assertJsonCount(1, 'stations')->assertJsonPath('stations.0.id', $assigned->id)
                ->assertJsonPath('summary.sales', $sale->total_amount)->assertJsonPath('orders.meta.total', 1);
            $this->getJson("/api/daily-reading?date={$date}&{$filter}")->assertOk()
                ->assertJsonPath('station.id', $assigned->id)->assertJsonPath('total.amount', $sale->total_amount);
            $this->getJson("/api/reports/cashiers?period=today&{$filter}")->assertOk()
                ->assertJsonPath('filters.stationId', $assigned->id)->assertJsonPath('cashiers.0.total', $sale->total_amount);
            $this->getJson("/api/reports/sales?period=today&{$filter}")->assertOk()
                ->assertJsonPath('summary.totalSales', $sale->total_amount)->assertJsonCount(1, 'stations');
            $this->getJson("/api/reports/sales/{$denied->id}")->assertNotFound();
            $this->getJson("/api/or-transactions/{$denied->id}")->assertNotFound();
            $this->postJson('/api/sale-remittances', ['order_ids' => [$denied->id]])->assertNotFound();
            $download = $this->get("/api/reports/sales/export?period=today&{$filter}")->assertOk()->assertDownload();
            unlink($download->baseResponse->getFile()->getPathname());
        }
        $this->assertSame($before, $actualRows());
    }

    private function fixture(): array
    {
        $station = Station::query()->create(['name' => 'Manager Station A', 'location' => 'CMU']);
        $other = Station::query()->create(['name' => 'Manager Station B', 'location' => 'CMU']);
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $item = Item::query()->create(['item_code' => 'ITEM-AUTH', 'name' => 'Verified Item', 'units_backup' => 'pc', 'unit' => 'pc']);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '15.00', 'is_active' => true]);
        $balance = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        $order = Order::query()->create([
            'order_number' => 'OWN-CASH', 'ordered_at' => now(), 'station_id' => $station->id,
            'cashier_id' => $manager->id, 'payment_method' => 'cash', 'total_amount' => '15.00',
        ]);

        return [$station, $other, $manager, $order, $item, $balance];
    }
}
