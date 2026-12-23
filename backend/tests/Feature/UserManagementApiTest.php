<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_password_changes_require_matching_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $profile = ['name' => 'New Admin', 'email' => 'new-admin@example.com', 'role' => 'admin', 'sex' => 'male'];
        $password = ['password' => 'replacement-password'];
        $mismatch = ['password_confirmation' => 'different-password'];

        $this->postJson('/api/users', $profile + $password)->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson('/api/users', $profile + $password + $mismatch)->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseMissing('users', ['email' => $profile['email']]);

        $created = $this->postJson('/api/users', $profile + $password + ['password_confirmation' => $password['password']])
            ->assertCreated()->json('user.id');
        $newPassword = ['password' => 'later-password'];
        $this->putJson("/api/users/{$created}", $profile + $newPassword)->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson("/api/users/{$created}", $profile + $newPassword + $mismatch)->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->putJson("/api/users/{$created}", $profile + $mismatch)->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check($password['password'], User::query()->findOrFail($created)->password));
    }

    public function test_user_management_requires_authentication(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
    }

    public function test_end_user_cannot_access_user_management(): void
    {
        Sanctum::actingAs(User::factory()->endUser()->create());

        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', [])->assertForbidden();
    }

    public function test_admin_can_list_search_and_view_users(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Zed Administrator']);
        $matchingUser = User::factory()->endUser()->create([
            'name' => 'Alice Operator',
            'email' => 'alice@example.com',
        ]);
        User::factory()->endUser()->create([
            'name' => 'Bob Operator',
            'email' => 'bob@example.com',
        ]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/users?search=alice')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingUser->id)
            ->assertJsonStructure(['data', 'links', 'meta']);

        $this->getJson("/api/users/{$matchingUser->id}")
            ->assertOk()
            ->assertJsonPath('user.email', 'alice@example.com')
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');
    }

    public function test_manager_cashier_workflow_keeps_users_in_their_station(): void
    {
        $station = Station::query()->create(['name' => 'Managed', 'location' => 'Main']);
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $ownCashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        $otherCashier = User::factory()->endUser()->create(['station_id' => $otherStation->id]);
        Sanctum::actingAs($manager);

        $this->getJson('/api/users')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $ownCashier->id);
        $this->getJson("/api/users/{$otherCashier->id}")->assertNotFound();
        $created = $this->postJson('/api/users', [
            'name' => 'Station Cashier', 'email' => 'station-cashier@example.com', 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
            'role' => UserRole::EndUser->value, 'sex' => 'male', 'station_id' => $otherStation->id,
        ])->assertCreated()->assertJsonPath('user.role', UserRole::EndUser->value)->assertJsonPath('user.station.id', $station->id);
        $this->putJson('/api/users/'.$created->json('user.id'), [
            'name' => 'Updated Cashier', 'email' => 'station-cashier@example.com', 'role' => UserRole::EndUser->value,
            'sex' => 'male', 'station_id' => $otherStation->id,
        ])->assertOk()->assertJsonPath('user.role', UserRole::EndUser->value)->assertJsonPath('user.station.id', $station->id);
    }

    public function test_admin_can_create_end_user_with_hashed_password(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);

        $response = $this->postJson('/api/users', [
            'name' => 'POS Operator',
            'email' => 'new.operator@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => UserRole::EndUser->value,
            'sex' => 'female',
            'station_id' => $station->id,
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('message', 'Employee created successfully.')
            ->assertJsonPath('user.role', UserRole::EndUser->value)
            ->assertJsonPath('user.sex', 'female')
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');

        $createdUser = User::query()->where('email', 'new.operator@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secure-password', $createdUser->password));
        $this->assertNotSame('secure-password', $createdUser->password);
    }

    public function test_admin_can_create_another_admin(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/users', [
            'name' => 'Second Administrator',
            'email' => 'second.admin@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => UserRole::Admin->value,
            'sex' => 'male',
        ])
            ->assertCreated()
            ->assertJsonPath('user.role', UserRole::Admin->value);
    }

    public function test_admin_can_assign_change_clear_and_search_employee_station(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $firstStation = Station::query()->create(['name' => 'Main Station', 'location' => 'Main']);
        $secondStation = Station::query()->create(['name' => 'Sugbahan', 'location' => 'Campus']);

        $response = $this->postJson('/api/users', [
            'name' => 'Station Employee', 'email' => 'station@example.com',
            'password' => 'secure-password', 'password_confirmation' => 'secure-password', 'role' => UserRole::EndUser->value,
            'sex' => 'female',
            'station_id' => $firstStation->id,
        ])->assertCreated()->assertJsonPath('user.station.name', 'Main Station');

        $userId = $response->json('user.id');
        $this->getJson('/api/users?search=Main Station')->assertOk()->assertJsonCount(1, 'data');
        $this->putJson("/api/users/{$userId}", [
            'name' => 'Station Employee', 'email' => 'station@example.com',
            'role' => UserRole::EndUser->value, 'sex' => 'female', 'station_id' => $secondStation->id,
        ])->assertOk()->assertJsonPath('user.station.name', 'Sugbahan');
        $this->putJson("/api/users/{$userId}", [
            'name' => 'Station Employee', 'email' => 'station@example.com',
            'role' => UserRole::EndUser->value, 'sex' => 'female', 'station_id' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors('station_id');

        $this->getJson('/api/employee-options')->assertOk()->assertJsonCount(2, 'stations');
        $this->postJson('/api/users', [
            'name' => 'Invalid Station', 'email' => 'invalid-station@example.com',
            'password' => 'secure-password', 'password_confirmation' => 'secure-password', 'role' => UserRole::EndUser->value,
            'sex' => 'male',
            'station_id' => 999999,
        ])->assertUnprocessable()->assertJsonValidationErrors('station_id');
    }

    public function test_all_non_admin_roles_require_and_keep_a_station(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $station = Station::query()->create(['name' => 'Main Station', 'location' => 'Main']);

        foreach ([UserRole::Manager, UserRole::EndUser, UserRole::Accounting, UserRole::Production, UserRole::Costing] as $role) {
            $email = $role->value.'@example.com';
            $this->postJson('/api/users', [
                'name' => $role->label(), 'email' => $email, 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
                'role' => $role->value, 'sex' => 'male', 'station_id' => null,
            ])->assertUnprocessable()->assertJsonValidationErrors('station_id');

            $this->postJson('/api/users', [
                'name' => $role->label(), 'email' => $email, 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
                'role' => $role->value, 'sex' => 'male', 'station_id' => $station->id,
            ])->assertCreated()->assertJsonPath('user.station.id', $station->id);
        }
    }

    public function test_admin_without_station_is_allowed_and_role_transition_requires_station(): void
    {
        $currentAdmin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        Sanctum::actingAs($currentAdmin);

        $this->putJson("/api/users/{$otherAdmin->id}", [
            'name' => $otherAdmin->name, 'email' => $otherAdmin->email,
            'role' => UserRole::Production->value, 'sex' => $otherAdmin->sex, 'station_id' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors('station_id');

        $accounting = User::factory()->accounting()->create();
        $this->putJson("/api/users/{$accounting->id}", [
            'name' => $accounting->name, 'email' => $accounting->email,
            'role' => UserRole::Admin->value, 'sex' => $accounting->sex, 'station_id' => null,
        ])->assertOk()->assertJsonPath('user.role', UserRole::Admin->value);
    }

    /** @param array<string, string> $overrides */
    #[DataProvider('invalidUserDataProvider')]
    public function test_create_rejects_invalid_user_data(array $overrides, string $invalidField): void
    {
        User::factory()->create(['email' => 'existing@example.com']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/users', array_merge([
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => UserRole::EndUser->value,
            'sex' => 'male',
        ], $overrides))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($invalidField);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidUserDataProvider(): array
    {
        return [
            'duplicate email' => [['email' => 'existing@example.com'], 'email'],
            'invalid email' => [['email' => 'not-an-email'], 'email'],
            'invalid role' => [['role' => 'supervisor'], 'role'],
            'retired delivery role' => [['role' => 'delivery'], 'role'],
            'short password' => [['password' => 'short'], 'password'],
            'invalid sex' => [['sex' => 'unknown'], 'sex'],
        ];
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $admin = User::factory()->admin()->create();
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $user = User::factory()->endUser()->create([
            'email' => 'operator@example.com',
            'password' => Hash::make('original-password'),
            'station_id' => $station->id,
        ]);
        $originalPasswordHash = $user->password;
        $user->createToken('pos-desktop');
        Sanctum::actingAs($admin);

        $this->putJson("/api/users/{$user->id}", [
            'name' => 'Updated Operator',
            'email' => 'operator@example.com',
            'role' => UserRole::EndUser->value,
            'sex' => 'female',
            'station_id' => $station->id,
        ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Updated Operator')
            ->assertJsonMissingPath('user.password');

        $this->assertSame($originalPasswordHash, $user->fresh()->password);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_admin_can_update_user_password_securely(): void
    {
        $admin = User::factory()->admin()->create();
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $user = User::factory()->endUser()->create([
            'password' => Hash::make('original-password'),
            'station_id' => $station->id,
        ]);
        $user->createToken('pos-desktop');
        Sanctum::actingAs($admin);

        $this->putJson("/api/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'password' => 'replacement-password',
            'password_confirmation' => 'replacement-password',
            'role' => UserRole::EndUser->value,
            'sex' => $user->sex,
            'station_id' => $station->id,
        ])
            ->assertOk()
            ->assertJsonMissingPath('user.password');

        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_admin_can_deactivate_and_reactivate_another_user(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->endUser()->create();
        $user->createToken('pos-desktop');
        Sanctum::actingAs($admin);

        $this->patchJson("/api/users/{$user->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('message', 'Employee deactivated successfully.')
            ->assertJsonPath('user.is_active', false);

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_active' => false]);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->patchJson("/api/users/{$user->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('message', 'Employee reactivated successfully.')
            ->assertJsonPath('user.is_active', true);
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/users/{$admin->id}/status", ['is_active' => false])
            ->assertConflict()
            ->assertJsonPath('message', 'You cannot deactivate your own account while signed in.');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
    }

    public function test_user_with_historical_records_can_be_deactivated_without_orphaning_history(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->endUser()->create();
        $station = Station::query()->create(['name' => 'Main Station', 'location' => 'Main']);
        Order::query()->create([
            'order_number' => 'ORD20261026000001',
            'ordered_at' => now(),
            'station_id' => $station->id,
            'cashier_id' => $cashier->id,
            'payment_method' => 'cash',
            'subtotal_amount' => '10.00',
            'discount_amount' => '0.00',
            'total_amount' => '10.00',
            'cash_received' => '10.00',
            'change_amount' => '0.00',
        ]);
        Sanctum::actingAs($admin);

        $this->patchJson("/api/users/{$cashier->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('user.is_active', false);

        $this->assertDatabaseHas('orders', ['cashier_id' => $cashier->id]);
    }

    public function test_stale_admin_cannot_deactivate_or_demote_the_remaining_admin(): void
    {
        $formerAdmin = User::factory()->admin()->create();
        $remainingAdmin = User::factory()->admin()->create();
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        Sanctum::actingAs($formerAdmin);

        DB::table('users')->where('id', $formerAdmin->id)->update(['role' => UserRole::EndUser->value]);

        $this->patchJson("/api/users/{$remainingAdmin->id}/status", ['is_active' => false])->assertForbidden();
        $this->putJson("/api/users/{$remainingAdmin->id}", [
            'name' => $remainingAdmin->name,
            'email' => $remainingAdmin->email,
            'role' => UserRole::EndUser->value,
            'sex' => $remainingAdmin->sex,
            'station_id' => $station->id,
        ])->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $remainingAdmin->id, 'is_active' => true, 'role' => 'admin']);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);

        $this->putJson("/api/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => UserRole::EndUser->value,
            'sex' => $admin->sex,
            'station_id' => $station->id,
        ])
            ->assertConflict()
            ->assertJsonPath('message', 'The system must have at least one administrator.');

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
    }

    public function test_user_list_identifies_the_only_active_admin_for_role_locking(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->getJson('/api/users')->assertOk()
            ->assertJsonPath('protected_admin_id', $admin->id);

        User::factory()->admin()->create();
        $this->getJson('/api/users')->assertOk()
            ->assertJsonPath('protected_admin_id', null);
    }

    public function test_admin_can_change_role_when_another_admin_remains(): void
    {
        $currentAdmin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        Sanctum::actingAs($currentAdmin);
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);

        $this->putJson("/api/users/{$otherAdmin->id}", [
            'name' => $otherAdmin->name,
            'email' => $otherAdmin->email,
            'role' => UserRole::EndUser->value,
            'sex' => $otherAdmin->sex,
            'station_id' => $station->id,
        ])
            ->assertOk()
            ->assertJsonPath('user.role', UserRole::EndUser->value);
    }
}
