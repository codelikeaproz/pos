<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ManagerUserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_list_search_and_pagination_never_enumerate_unauthorized_users(): void
    {
        [$station, $otherStation, $manager] = $this->context();
        foreach (range(1, 11) as $number) {
            User::factory()->endUser()->create(['name' => "Own Cashier {$number}", 'station_id' => $station->id]);
        }
        $foreign = User::factory()->endUser()->create(['name' => 'Hidden Cashier', 'email' => 'hidden@example.com', 'station_id' => $otherStation->id]);
        User::factory()->admin()->create(['name' => 'Hidden Admin']);
        User::factory()->manager()->create(['station_id' => $station->id]);
        User::factory()->accounting()->create(['station_id' => $station->id]);
        User::factory()->production()->create(['station_id' => $station->id]);
        User::factory()->costing()->create(['station_id' => $station->id]);
        Sanctum::actingAs($manager);

        $this->getJson('/api/users?per_page=10')->assertOk()->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 11)->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/users?search=Hidden')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
        $this->getJson("/api/users/{$foreign->id}")->assertNotFound();
    }

    #[DataProvider('protectedRoles')]
    public function test_manager_create_forces_cashier_and_own_station(string $requestedRole): void
    {
        [$station, $otherStation, $manager] = $this->context();
        Sanctum::actingAs($manager);

        $response = $this->postJson('/api/users', [
            'name' => "Requested {$requestedRole}",
            'email' => "{$requestedRole}@example.com",
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => $requestedRole,
            'sex' => 'male',
            'station_id' => $otherStation->id,
        ])->assertCreated();

        $response->assertJsonPath('user.role', UserRole::EndUser->value)
            ->assertJsonPath('user.station.id', $station->id);
    }

    #[DataProvider('protectedRoles')]
    public function test_manager_update_cannot_escalate_role_or_transfer_station(string $requestedRole): void
    {
        [$station, $otherStation, $manager] = $this->context();
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        Sanctum::actingAs($manager);

        $this->putJson("/api/users/{$cashier->id}", [
            'name' => 'Updated Cashier', 'email' => $cashier->email, 'role' => $requestedRole,
            'sex' => 'female', 'station_id' => $otherStation->id,
        ])->assertOk()->assertJsonPath('user.role', UserRole::EndUser->value)
            ->assertJsonPath('user.station.id', $station->id);
    }

    public function test_manager_cannot_manage_foreign_cashier_or_other_roles_by_direct_id(): void
    {
        [$station, $otherStation, $manager] = $this->context();
        $targets = [
            User::factory()->endUser()->create(['station_id' => $otherStation->id]),
            User::factory()->admin()->create(),
            User::factory()->manager()->create(['station_id' => $station->id]),
            User::factory()->accounting()->create(['station_id' => $station->id]),
            User::factory()->production()->create(['station_id' => $station->id]),
            User::factory()->costing()->create(['station_id' => $station->id]),
        ];
        Sanctum::actingAs($manager);

        foreach ($targets as $target) {
            $this->getJson("/api/users/{$target->id}")->assertNotFound();
            $this->putJson("/api/users/{$target->id}", [
                'name' => 'Unauthorized', 'email' => $target->email, 'role' => 'cashier',
                'sex' => $target->sex, 'station_id' => $station->id,
            ])->assertNotFound();
            $this->patchJson("/api/users/{$target->id}/status", ['is_active' => false])->assertNotFound();
            $this->patchJson("/api/users/{$target->id}/status", ['is_active' => true])->assertNotFound();
        }
    }

    public function test_manager_can_deactivate_and_reactivate_own_cashier_without_losing_history(): void
    {
        [$station, , $manager] = $this->context();
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        $cashier->createToken('pos-desktop');
        $order = Order::query()->create([
            'order_number' => 'MANAGER-HISTORY', 'ordered_at' => now(), 'station_id' => $station->id,
            'cashier_id' => $cashier->id, 'payment_method' => 'cash', 'subtotal_amount' => '10.00',
            'discount_amount' => '0.00', 'total_amount' => '10.00', 'cash_received' => '10.00', 'change_amount' => '0.00',
        ]);
        Sanctum::actingAs($manager);

        $this->patchJson("/api/users/{$cashier->id}/status", ['is_active' => false])
            ->assertOk()->assertJsonPath('user.is_active', false);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $cashier->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'cashier_id' => $cashier->id]);
        $this->patchJson("/api/users/{$cashier->id}/status", ['is_active' => true])
            ->assertOk()->assertJsonPath('user.is_active', true);
    }

    public function test_manager_without_station_is_denied_every_management_operation(): void
    {
        $cashier = User::factory()->endUser()->create(['station_id' => null]);
        $manager = User::factory()->manager()->create(['station_id' => null]);
        Sanctum::actingAs($manager);
        $payload = ['name' => 'Cashier', 'email' => 'cashier@example.com', 'password' => 'secure-password', 'password_confirmation' => 'secure-password', 'role' => 'admin', 'sex' => 'male'];

        $this->getJson('/api/users')->assertConflict();
        $this->getJson('/api/employee-options')->assertConflict();
        $this->postJson('/api/users', $payload)->assertConflict();
        $this->getJson("/api/users/{$cashier->id}")->assertConflict();
        $this->putJson("/api/users/{$cashier->id}", $payload)->assertConflict();
        $this->patchJson("/api/users/{$cashier->id}/status", ['is_active' => false])->assertConflict();
    }

    public function test_non_management_roles_cannot_access_user_management(): void
    {
        foreach ([User::factory()->endUser()->create(), User::factory()->accounting()->create(), User::factory()->production()->create(), User::factory()->costing()->create()] as $user) {
            Sanctum::actingAs($user);
            $this->getJson('/api/users')->assertForbidden();
            $this->postJson('/api/users', [])->assertForbidden();
        }
    }

    /** @return array<string, array{string}> */
    public static function protectedRoles(): array
    {
        return [
            'admin' => ['admin'],
            'manager' => ['manager'],
            'accounting' => ['accounting'],
            'production' => ['production'],
            'costing' => ['costing'],
        ];
    }

    /** @return array{Station, Station, User} */
    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Managed', 'location' => 'Main']);
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);

        return [$station, $otherStation, User::factory()->manager()->create(['station_id' => $station->id])];
    }
}
