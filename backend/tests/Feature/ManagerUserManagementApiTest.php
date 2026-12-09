<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\Order;
use App\Models\Price;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ManagerUserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_authority_preserves_six_roles_and_defines_only_operational_subordinates(): void
    {
        $this->assertSame(['admin', 'manager', 'cashier', 'accounting', 'production', 'costing'], array_column(UserRole::cases(), 'value'));
        $this->assertSame(['cashier', 'accounting', 'production', 'costing'], array_column(UserRole::managerSubordinateRoles(), 'value'));
    }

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
            ->assertJsonPath('meta.total', 14)->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/users?search=Hidden')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
        $this->getJson("/api/users/{$foreign->id}")->assertNotFound();
    }

    public function test_managers_list_and_filter_only_their_five_subordinates(): void
    {
        [$station, $otherStation, $manager] = $this->context();
        $otherManager = User::factory()->manager()->create(['station_id' => $otherStation->id]);
        User::factory()->admin()->create();
        foreach ([$manager, $otherManager] as $actor) {
            User::factory()->endUser()->count(2)->create(['station_id' => $actor->station_id]);
            User::factory()->accounting()->create(['station_id' => $actor->station_id, 'name' => 'Find Accountant']);
            User::factory()->production()->create(['station_id' => $actor->station_id, 'is_active' => false]);
            User::factory()->costing()->create(['station_id' => $actor->station_id]);
        }
        foreach ([$manager, $otherManager] as $actor) {
            Sanctum::actingAs($actor);
            $response = $this->getJson('/api/users')->assertOk()->assertJsonPath('meta.total', 5);
            $this->assertSame([$actor->station_id], array_values(array_unique(array_column(array_column($response->json('data'), 'station'), 'id'))));
            $this->getJson('/api/users?role=accounting&search=Find&status=active')->assertOk()->assertJsonPath('meta.total', 1);
            $this->getJson('/api/users?status=inactive')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.role', 'production');
            $this->getJson('/api/users?role=admin')->assertUnprocessable()->assertJsonValidationErrors('role');
            $this->getJson('/api/employee-options')->assertOk()
                ->assertJsonPath('roles', ['cashier', 'accounting', 'production', 'costing'])
                ->assertJsonPath('stations.0.id', $actor->station_id);
        }
    }

    #[DataProvider('subordinateRoles')]
    public function test_manager_creates_all_subordinate_roles_at_own_station(string $role): void
    {
        [$station, $otherStation, $manager] = $this->context();
        Sanctum::actingAs($manager);

        $response = $this->postJson('/api/users', [
            'name' => 'Subordinate', 'email' => 'subordinate@example.com', 'password' => 'secure-password',
            'password_confirmation' => 'secure-password', 'role' => $role, 'sex' => 'male',
            'station_id' => $otherStation->id, 'is_active' => false,
        ])->assertCreated()->assertJsonPath('user.role', $role)->assertJsonPath('user.station.id', $station->id)
            ->assertJsonPath('user.is_active', true)->assertJsonMissingPath('user.password');
        $user = User::query()->findOrFail($response->json('user.id'));
        $this->assertTrue(Hash::check('secure-password', $user->password));
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secure-password'])
            ->assertOk()->assertJsonPath('user.role', $role);
    }

    #[DataProvider('protectedRoles')]
    public function test_manager_rejects_protected_and_unsupported_role_assignments(string $role): void
    {
        [$station, $otherStation, $manager] = $this->context();
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        Sanctum::actingAs($manager);
        $this->postJson('/api/users', [
            'name' => 'Unauthorized', 'email' => 'unauthorized@example.com', 'role' => $role,
            'sex' => 'male', 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->putJson("/api/users/{$cashier->id}", [
            'name' => 'Unauthorized', 'email' => $cashier->email, 'role' => $role,
            'sex' => 'female', 'station_id' => $otherStation->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseMissing('users', ['email' => 'unauthorized@example.com']);
        $this->assertDatabaseHas('users', ['id' => $cashier->id, 'role' => 'cashier', 'station_id' => $station->id]);
    }

    public function test_manager_cannot_manage_foreign_cashier_or_other_roles_by_direct_id(): void
    {
        [$station, $otherStation, $manager] = $this->context();
        $targets = [
            User::factory()->endUser()->create(['station_id' => $otherStation->id]),
            User::factory()->admin()->create(),
            $manager,
            User::factory()->manager()->create(['station_id' => $station->id]),
            User::factory()->accounting()->create(['station_id' => $otherStation->id]),
            User::factory()->production()->create(['station_id' => $otherStation->id]),
            User::factory()->costing()->create(['station_id' => $otherStation->id]),
        ];
        Sanctum::actingAs($manager);

        foreach ($targets as $target) {
            $this->getJson("/api/users/{$target->id}")->assertNotFound();
            $this->putJson("/api/users/{$target->id}", [])->assertNotFound();
            $this->putJson("/api/users/{$target->id}", [
                'name' => 'Unauthorized', 'email' => $target->email, 'role' => 'cashier',
                'sex' => $target->sex, 'station_id' => $station->id,
            ])->assertNotFound();
            $this->patchJson("/api/users/{$target->id}/status", ['is_active' => false])->assertNotFound();
            $this->patchJson("/api/users/{$target->id}/status", ['is_active' => true])->assertNotFound();
        }
    }

    public function test_manager_mutations_recheck_target_after_administrative_reassignment(): void
    {
        [$station, $otherStation, $manager] = $this->context();
        Sanctum::actingAs($manager);

        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        User::retrieved(function (User $snapshot) use ($cashier, $otherStation): void {
            if ($snapshot->is($cashier) && $snapshot->station_id === $cashier->station_id) {
                User::query()->whereKey($snapshot->id)->update(['station_id' => $otherStation->id]);
            }
        });
        $this->putJson("/api/users/{$cashier->id}", [
            'name' => 'Unauthorized rename', 'email' => $cashier->email, 'role' => 'cashier',
            'sex' => $cashier->sex, 'station_id' => $station->id,
        ])->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $cashier->id, 'name' => $cashier->name, 'station_id' => $otherStation->id]);

        $promoted = User::factory()->endUser()->create(['station_id' => $station->id]);
        User::retrieved(function (User $snapshot) use ($promoted): void {
            if ($snapshot->is($promoted) && $snapshot->role === UserRole::EndUser) {
                User::query()->whereKey($snapshot->id)->update(['role' => UserRole::Manager->value]);
            }
        });
        $this->patchJson("/api/users/{$promoted->id}/status", ['is_active' => false])->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $promoted->id, 'role' => UserRole::Manager->value, 'is_active' => true]);
    }

    #[DataProvider('subordinateRoles')]
    public function test_manager_can_deactivate_and_reactivate_subordinates_without_losing_history(string $role): void
    {
        [$station, , $manager] = $this->context();
        $cashier = User::factory()->create(['role' => $role, 'station_id' => $station->id]);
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
        $credentials = ['email' => $cashier->email, 'password' => 'password'];
        $this->postJson('/api/login', $credentials)->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'cashier_id' => $cashier->id]);
        $this->patchJson("/api/users/{$cashier->id}/status", ['is_active' => true])
            ->assertOk()->assertJsonPath('user.is_active', true);
        $this->postJson('/api/login', $credentials)->assertOk()->assertJsonPath('user.role', $role);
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

    public function test_reassignment_revokes_the_old_session_and_preserves_cashier_history(): void
    {
        [$station, $otherStation, $manager] = $this->context();
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        $item = Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup']);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '15.00', 'is_active' => true]);
        StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        $cashierToken = $cashier->createToken('pos-desktop')->plainTextToken;
        $managerToken = $manager->createToken('pos-desktop')->plainTextToken;
        $sale = $this->withToken($cashierToken)->postJson('/api/pos/checkout', [
            'items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '15.00']],
            'paymentMethod' => 'cash', 'cashReceived' => '15.00',
        ])->assertCreated()->json('order.id');

        $this->app['auth']->forgetGuards();
        $this->withToken($managerToken)->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.activeCashiers', 1);
        $this->putJson("/api/users/{$cashier->id}", [
            'name' => $cashier->name, 'email' => $cashier->email, 'sex' => $cashier->sex,
            'role' => 'production', 'station_id' => $otherStation->id,
        ])->assertOk()->assertJsonPath('user.id', $cashier->id)->assertJsonPath('user.role', 'production')
            ->assertJsonPath('user.station.id', $station->id);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('summary.activeCashiers', 0);
        $this->getJson('/api/reports/cashiers')->assertOk()->assertJsonPath('cashiers.0.cashier.id', $cashier->id)
            ->assertJsonPath('cashiers.0.total', '15.00');
        $this->getJson("/api/reports/sales/{$sale}")->assertOk();
        $this->assertDatabaseHas('orders', ['id' => $sale, 'cashier_id' => $cashier->id, 'station_id' => $station->id, 'total_amount' => '15.00']);

        $this->app['auth']->forgetGuards();
        $this->withToken($cashierToken)->getJson('/api/current-user')->assertUnauthorized();
        $token = $this->postJson('/api/login', ['email' => $cashier->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.role', 'production')->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/pos/items')->assertForbidden();
        $this->getJson('/api/productions')->assertOk();
    }

    public function test_manager_can_reset_subordinate_password_without_changing_role(): void
    {
        [$station, , $manager] = $this->context();
        $employee = User::factory()->accounting()->create(['station_id' => $station->id]);
        $employee->createToken('pos-desktop');
        Sanctum::actingAs($manager);
        $this->putJson("/api/users/{$employee->id}", [
            'name' => $employee->name, 'email' => $employee->email, 'sex' => $employee->sex, 'role' => 'accounting',
            'password' => 'replacement-password', 'password_confirmation' => 'replacement-password',
        ])->assertOk()->assertJsonPath('user.role', 'accounting');
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $employee->id]);
        $this->assertTrue(Hash::check('replacement-password', $employee->fresh()->password));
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
            'unsupported' => ['delivery'],
        ];
    }

    /** @return array<string, array{string}> */
    public static function subordinateRoles(): array
    {
        return [
            'cashier' => ['cashier'],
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
