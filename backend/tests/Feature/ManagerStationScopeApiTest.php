<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Item;
use App\Models\Order;
use App\Models\Price;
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
        $this->postJson('/api/users', [...$input, 'credit_limit' => '2.999'])->assertUnprocessable()->assertJsonValidationErrors('station_id');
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

        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $otherStation->id]));
        $this->getJson("/api/orders?station_id={$ownStation->id}")->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $otherOrder->id);
        $this->getJson("/api/orders/{$ownOrder->id}")->assertNotFound();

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

    public function test_manager_can_create_and_update_the_global_credit_limit(): void
    {
        $station = Station::query()->create(['name' => 'Own', 'location' => 'Own']);
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        $input = ['first_name' => 'Test', 'last_name' => 'Customer', 'address' => 'Main', 'credit_limit' => '9999.00'];
        $id = $this->postJson('/api/customers', $input)->assertCreated()->assertJsonPath('customer.creditLimit', '9999.00')->json('customer.id');
        $this->putJson("/api/customers/{$id}", [...$input, 'credit_limit' => '2.999'])->assertUnprocessable()->assertJsonValidationErrors('credit_limit');
        $input['credit_limit'] = '750.00';
        $this->putJson("/api/customers/{$id}", [...$input, 'address' => 'Updated'])->assertOk()
            ->assertJsonPath('customer.address', 'Updated')->assertJsonPath('customer.creditLimit', '750.00');
        $this->assertDatabaseHas('customers', ['id' => $id, 'credit_limit' => '750.00']);
    }

    public function test_unassigned_manager_cannot_access_customer_management(): void
    {
        $customer = Customer::query()->create(['name' => 'Test Customer', 'address' => 'Main', 'credit_limit' => '500.00']);
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => null]));
        $input = ['first_name' => 'Test', 'last_name' => 'Customer', 'address' => 'Main'];
        $this->getJson('/api/customers')->assertConflict();
        $this->postJson('/api/customers', $input)->assertConflict();
        $this->putJson("/api/customers/{$customer->id}", $input)->assertConflict();
        $this->patchJson("/api/customers/{$customer->id}/status", ['is_active' => false])->assertConflict();
    }

    public function test_manager_cannot_use_deferred_or_admin_only_routes(): void
    {
        [$station, , $manager] = $this->orders();
        Sanctum::actingAs($manager);
        foreach (['accounting-dashboard', 'stations'] as $route) {
            $this->getJson("/api/{$route}?station_id={$station->id}")->assertForbidden();
        }
    }

    public function test_manager_checkout_keeps_actual_actor_in_station_cashier_report(): void
    {
        [$station, $foreignStation, $manager, $ownOrder, $foreignOrder] = $this->orders();
        $item = $ownOrder->orderItems()->firstOrFail();
        Price::query()->create(['station_id' => $station->id, 'item_id' => $item->item_id, 'amount' => '15.00', 'is_active' => true]);
        Sanctum::actingAs($manager);

        $saleId = $this->postJson('/api/pos/checkout', [
            'station_id' => $foreignStation->id, 'cashier_id' => $foreignOrder->cashier_id,
            'items' => [['itemId' => $item->item_id, 'quantity' => '1.00', 'expectedUnitPrice' => '15.00']],
            'paymentMethod' => 'cash', 'cashReceived' => '15.00',
        ])->assertCreated()->json('order.id');
        $this->assertDatabaseHas('orders', ['id' => $saleId, 'station_id' => $station->id, 'cashier_id' => $manager->id]);
        $response = $this->getJson("/api/reports/cashiers?station_id={$foreignStation->id}")->assertOk()
            ->assertJsonPath('filters.stationId', $station->id);
        $actors = array_column(array_column($response->json('cashiers'), 'cashier'), 'id');
        $this->assertContains($manager->id, $actors);
        $this->assertNotContains($foreignOrder->cashier_id, $actors);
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
