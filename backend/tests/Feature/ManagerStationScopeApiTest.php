<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\Order;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ManagerStationScopeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_authenticates_and_current_user_exposes_assigned_station(): void
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $manager = User::factory()->manager()->create([
            'email' => 'manager@example.com',
            'password' => Hash::make('password'),
            'station_id' => $station->id,
        ]);

        $token = $this->postJson('/api/login', ['email' => $manager->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.role', UserRole::Manager->value)
            ->assertJsonPath('user.station.id', $station->id)->json('token');

        $this->withToken($token)->getJson('/api/current-user')->assertOk()
            ->assertJsonPath('user.role', UserRole::Manager->value)
            ->assertJsonPath('user.station.name', 'Main')
            ->assertJsonMissingPath('user.privileges');
    }

    public function test_admin_cannot_create_or_update_manager_without_valid_station(): void
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $admin = User::factory()->admin()->create();
        $accounting = User::factory()->accounting()->create();
        Sanctum::actingAs($admin);

        $input = ['name' => 'Manager', 'email' => 'manager@example.com', 'password' => 'secure-password', 'password_confirmation' => 'secure-password', 'role' => 'manager', 'sex' => 'male'];
        $this->postJson('/api/users', $input)->assertUnprocessable()->assertJsonValidationErrors('station_id');
        $this->postJson('/api/users', $input + ['station_id' => 999999])->assertUnprocessable()->assertJsonValidationErrors('station_id');
        $this->postJson('/api/users', $input + ['station_id' => $station->id])->assertCreated()->assertJsonPath('user.station.id', $station->id);

        $this->putJson("/api/users/{$accounting->id}", [
            'name' => $accounting->name, 'email' => $accounting->email, 'role' => 'manager', 'sex' => $accounting->sex,
        ])->assertUnprocessable()->assertJsonValidationErrors('station_id');
    }

    public function test_manager_order_access_uses_authenticated_station_for_filters_and_direct_ids(): void
    {
        [$ownStation, $otherStation, $manager, $ownOrder, $otherOrder] = $this->orders();
        Sanctum::actingAs($manager);

        $this->getJson("/api/orders?station_id={$otherStation->id}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ownOrder->id);
        $this->getJson("/api/orders/{$ownOrder->id}")->assertOk();
        $this->getJson("/api/orders/{$otherOrder->id}")->assertNotFound();
        $this->getJson("/api/or-transactions?station_id={$otherStation->id}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ownOrder->id);
        $this->getJson("/api/or-transactions/{$ownOrder->id}")->assertOk();
        $this->getJson("/api/or-transactions/{$otherOrder->id}")->assertNotFound();
        $this->getJson("/api/reports/sales/{$ownOrder->id}")->assertOk();
        $this->getJson("/api/reports/sales/{$otherOrder->id}")->assertNotFound();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson("/api/orders?station_id={$otherStation->id}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $otherOrder->id);
        $this->getJson("/api/orders/{$otherOrder->id}")->assertOk();
    }

    public function test_manager_cannot_void_another_station_order_and_missing_station_is_denied(): void
    {
        [, , $manager, , $otherOrder, $otherStock] = $this->orders();
        Sanctum::actingAs($manager);

        $this->postJson("/api/orders/{$otherOrder->id}/void", ['reason' => 'Cross-station attempt'])->assertNotFound();
        $this->assertSame('5.00', $otherStock->fresh()->quantity);
        $this->assertSame('COMPLETED', $otherOrder->fresh()->status);

        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => null]));
        $this->getJson('/api/orders')->assertConflict()->assertJsonPath('message', 'This account is not assigned to a Station.');
        $this->getJson('/api/or-transactions')->assertConflict();
        $this->getJson("/api/or-transactions/{$otherOrder->id}")->assertConflict();
        $this->getJson("/api/reports/sales/{$otherOrder->id}")->assertConflict();
    }

    /** @return array{Station, Station, User, Order, Order, StationItem} */
    private function orders(): array
    {
        $ownStation = Station::query()->create(['name' => 'Own', 'location' => 'Own']);
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $manager = User::factory()->manager()->create(['station_id' => $ownStation->id]);
        $ownCashier = User::factory()->endUser()->create(['station_id' => $ownStation->id]);
        $otherCashier = User::factory()->endUser()->create(['station_id' => $otherStation->id]);
        $item = Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup', 'price' => '15.00']);
        StationItem::query()->create(['station_id' => $ownStation->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        $otherStock = StationItem::query()->create(['station_id' => $otherStation->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        $ownOrder = $this->order($ownStation, $ownCashier, $item, 'OWN');
        $otherOrder = $this->order($otherStation, $otherCashier, $item, 'OTHER');

        return [$ownStation, $otherStation, $manager, $ownOrder, $otherOrder, $otherStock];
    }

    private function order(Station $station, User $cashier, Item $item, string $number): Order
    {
        $order = Order::query()->create([
            'order_number' => $number, 'ordered_at' => now(), 'station_id' => $station->id, 'cashier_id' => $cashier->id,
            'payment_method' => 'cash', 'status' => 'COMPLETED', 'subtotal_amount' => '15.00', 'total_amount' => '15.00',
            'cash_received' => '15.00', 'change_amount' => '0.00',
        ]);
        $order->orderItems()->create([
            'item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name, 'unit' => $item->units_backup,
            'quantity' => '1.00', 'unit_price' => '15.00', 'subtotal' => '15.00',
        ]);

        return $order;
    }
}
