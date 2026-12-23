<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdministrativeAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_events_preserve_before_and_after_state_without_duplicates(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Original Administrator']);
        $main = Station::create(['name' => 'Main Gate', 'location' => 'Campus']);
        $annex = Station::create(['name' => 'Annex', 'location' => 'Campus']);
        Sanctum::actingAs($admin);

        $payload = ['name' => 'Operator', 'email' => 'operator-private@example.com', 'sex' => 'male',
            'role' => 'cashier', 'station_id' => $main->id, 'password' => 'initial-private', 'password_confirmation' => 'initial-private'];
        $employee = User::findOrFail($this->postJson('/api/users', $payload)->assertCreated()->json('user.id'));
        unset($payload['password'], $payload['password_confirmation']);
        $url = '/api/users/'.$employee->id;

        $payload['name'] = 'Operator Renamed';
        $this->putJson($url, $payload)->assertOk();
        $this->putJson($url, $payload)->assertOk();
        $employee->createToken('desktop');
        $payload['role'] = 'accounting';
        $this->putJson($url, $payload)->assertOk();
        $employee->createToken('desktop');
        $payload['station_id'] = $annex->id;
        $this->putJson($url, $payload)->assertOk();
        $employee->createToken('desktop');
        $this->putJson($url, $payload + ['password' => 'changed-private', 'password_confirmation' => 'changed-private'])->assertOk();
        $employee->createToken('desktop');
        $this->patchJson($url.'/status', ['is_active' => false])->assertOk();
        $this->patchJson($url.'/status', ['is_active' => false])->assertOk();
        $this->patchJson($url.'/status', ['is_active' => true])->assertOk();

        $admin->update(['name' => 'Renamed Administrator']);
        $main->update(['name' => 'Renamed Main Gate']);
        $events = AuditLog::query()->orderBy('id')->get();
        $this->assertSame(['CREATED', 'UPDATED', 'ROLE_CHANGED', 'STATION_CHANGED', 'PASSWORD_RESET', 'DEACTIVATED', 'ACTIVATED'],
            $events->map(fn (AuditLog $event) => $event->action->value)->all());
        $this->assertSame('Original Administrator', $events[2]->user_name);
        $this->assertSame('admin', $events[2]->user_role);
        $this->assertSame('cashier', $events[2]->old_values['role']);
        $this->assertSame('accounting', $events[2]->new_values['role']);
        $this->assertSame('Main Gate', $events[3]->old_values['station_name']);
        $this->assertSame('Annex', $events[3]->station_name);
        $this->assertSame([1, 1, 1, 1], $events->slice(2, 4)->map(fn ($event) => $event->metadata['sessions_revoked'])->values()->all());
        $this->assertSame(0, $employee->tokens()->count());
        foreach ([$payload['email'], 'initial-private', 'changed-private', $employee->fresh()->password] as $secret) {
            $this->assertStringNotContainsString($secret, $events->toJson());
        }
    }

    public function test_customer_and_station_events_keep_actual_scope_and_safe_values(): void
    {
        $station = Station::create(['name' => 'Assigned Station', 'location' => 'Campus']);
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        Sanctum::actingAs($manager);
        $payload = ['first_name' => 'Private', 'last_name' => 'Customer', 'address' => 'Sensitive address'];
        $id = $this->postJson('/api/customers', $payload)->assertCreated()->json('customer.id');
        $this->putJson("/api/customers/$id", [...$payload, 'credit_limit' => '1200.09'])->assertOk();
        $this->putJson("/api/customers/$id", [...$payload, 'last_name' => 'NewName'])->assertOk();
        $this->patchJson("/api/customers/$id/status", ['is_active' => false])->assertOk();
        $this->patchJson("/api/customers/$id/status", ['is_active' => true])->assertOk();
        $events = AuditLog::where('module', AuditModule::CustomerManagement)->orderBy('id')->get();
        $this->assertSame(['CREATED', 'CREDIT_LIMIT_UPDATED', 'UPDATED', 'DEACTIVATED', 'ACTIVATED'],
            $events->map(fn ($event) => $event->action->value)->all());
        $this->assertNull($events[1]->station_id);
        $this->assertSame($station->id, $events[1]->actor_station_id);
        $this->assertSame('500.00', $events[1]->old_values['credit_limit']);
        $this->assertSame('1200.09', $events[1]->new_values['credit_limit']);
        $this->assertStringNotContainsString('Sensitive address', $events->toJson());

        Sanctum::actingAs(User::factory()->admin()->create());
        $id = $this->postJson('/api/stations', ['name' => 'Temporary Site', 'location' => 'West'])->assertCreated()->json('station.id');
        $this->putJson("/api/stations/$id", ['name' => 'Revised Site', 'location' => 'East'])->assertOk();
        $this->deleteJson("/api/stations/$id")->assertOk();
        $events = AuditLog::where('module', AuditModule::StationManagement)->orderBy('id')->get();
        $this->assertSame(['CREATED', 'UPDATED', 'DELETED'], $events->map(fn ($event) => $event->action->value)->all());
        $this->assertSame('Temporary Site', $events[0]->station_name);
        $this->assertSame('Temporary Site', $events[1]->old_values['name']);
        $this->assertSame('Revised Site', $events[2]->station_name);
        $this->assertEquals($id, $events[2]->entity_id);
    }

    public function test_login_and_confirmed_logout_cover_all_roles_and_rejections_are_anonymous(): void
    {
        $station = Station::create(['name' => 'Login Station', 'location' => 'Campus']);
        $users = [];
        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role, 'station_id' => $role === UserRole::Admin ? null : $station->id]);
            $token = $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->json('token');
            $this->withToken($token)->postJson('/api/logout')->assertOk();
            Auth::forgetGuards();
            $this->postJson('/api/logout')->assertUnauthorized();
            $this->flushHeaders();
            $users[] = $user;
        }

        $events = AuditLog::query()->orderBy('id')->get();
        $this->assertCount(12, $events);
        foreach ($users as $index => $user) {
            [$entry, $exit] = [$events[$index * 2], $events[$index * 2 + 1]];
            $this->assertSame(AuditAction::LoggedIn, $entry->action);
            $this->assertSame(AuditAction::LoggedOut, $exit->action);
            $this->assertSame($user->name, $entry->user_name);
            $this->assertSame($user->role->value, $exit->user_role);
            $this->assertSame($user->station_id, $entry->actor_station_id);
        }

        $this->postJson('/api/login', ['email' => 'unknown-private@example.com', 'password' => 'failed-secret'])->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Invalid credentials.');
        $failure = AuditLog::latest('id')->firstOrFail();
        $this->assertSame(AuditAction::LoginFailed, $failure->action);
        $this->assertNull($failure->user_id);
        $this->assertNull($failure->entity_id);
        $this->assertNull($failure->metadata);
        RateLimiter::clear('audit:anonymous-sign-in');
    }

    public function test_profile_changes_use_historical_actor_and_revoke_sessions_with_password_change(): void
    {
        $user = User::factory()->endUser()->create();
        $user->createToken('desktop');
        Sanctum::actingAs($user);
        $payload = ['name' => 'Updated Profile', 'sex' => 'female', 'email' => $user->email];
        $this->patchJson('/api/current-user', $payload)->assertOk();
        $this->patchJson('/api/current-user', $payload + ['password' => 'private-new-password', 'password_confirmation' => 'private-new-password'])->assertOk();

        $events = AuditLog::query()->orderBy('id')->get();
        $this->assertSame($user->name, $events[0]->user_name);
        $this->assertSame('Updated Profile', $events[0]->new_values['name']);
        $this->assertSame('Updated Profile', $events[1]->user_name);
        $this->assertSame(AuditAction::PasswordChanged, $events[1]->action);
        $this->assertSame(1, $events[1]->metadata['sessions_revoked']);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertStringNotContainsString('private-new-password', $events->toJson());
    }

    public function test_failed_audit_rolls_back_account_change_but_preserves_revocation(): void
    {
        $admin = User::factory()->admin()->create();
        $station = Station::create(['name' => 'Main Gate', 'location' => 'Campus']);
        $user = User::factory()->endUser()->create(['station_id' => $station->id]);
        $user->createToken('desktop');
        Sanctum::actingAs($admin);
        AuditLog::creating(fn () => false);

        $this->putJson('/api/users/'.$user->id, ['name' => 'Should Roll Back', 'email' => $user->email,
            'sex' => 'male', 'role' => 'accounting', 'station_id' => $station->id,
            'password' => 'rolled-back-password', 'password_confirmation' => 'rolled-back-password'])->assertServerError();
        $this->assertSame(UserRole::EndUser, $user->fresh()->role);
        $this->assertSame($user->name, $user->fresh()->name);
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseCount('audit_logs', 0);

        $this->postJson('/api/stations', ['name' => 'Rollback Station', 'location' => 'Campus'])->assertServerError();
        $this->assertDatabaseMissing('stations', ['name' => 'Rollback Station']);
    }

    public function test_failed_login_audit_rolls_back_issued_token_and_logout_still_removes_token(): void
    {
        $user = User::factory()->endUser()->create();
        AuditLog::creating(fn () => false);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertServerError();
        $this->assertSame(0, $user->tokens()->count());
        $token = $user->createToken('desktop')->plainTextToken;
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_denied_administrative_requests_leave_no_business_audit(): void
    {
        $home = Station::create(['name' => 'Home', 'location' => 'Campus']);
        $other = Station::create(['name' => 'Other', 'location' => 'Campus']);
        $manager = User::factory()->manager()->create(['station_id' => $home->id]);
        $foreign = User::factory()->endUser()->create(['station_id' => $other->id]);
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($manager);
        $this->patchJson("/api/users/{$foreign->id}/status", ['is_active' => false])->assertNotFound();
        $this->patchJson("/api/users/{$admin->id}/status", ['is_active' => false])->assertNotFound();
        $this->postJson('/api/stations', ['name' => 'Forbidden', 'location' => 'Campus'])->assertForbidden();
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => null]));
        $this->postJson('/api/customers', ['first_name' => 'Missing', 'last_name' => 'Station', 'address' => 'Campus'])->assertConflict();
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_only_material_report_endpoints_record_authorized_generation(): void
    {
        $station = Station::create(['name' => 'Accounting Station', 'location' => 'Campus']);
        $foreign = Station::create(['name' => 'Foreign Station', 'location' => 'Campus']);
        $accounting = User::factory()->accounting()->create(['station_id' => $station->id]);
        Sanctum::actingAs($accounting);
        $this->getJson('/api/credit-monitoring')->assertOk();
        $this->getJson('/api/reports/sales')->assertOk();
        $this->assertDatabaseCount('audit_logs', 0);

        $this->getJson('/api/credit-monitoring/print?from_date=2026-12-01&to_date=2026-12-24&search=private')->assertOk();
        $response = $this->get('/api/reports/sales/export?period=custom&from=2026-12-01&to=2026-12-24&station_id='.$foreign->id)->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        unlink($path);

        $events = AuditLog::query()->orderBy('id')->get();
        $this->assertSame(['REPORT_GENERATED', 'EXPORT_GENERATED'], $events->map(fn ($event) => $event->action->value)->all());
        $this->assertSame([$station->id, $station->id], $events->pluck('station_id')->all());
        $this->assertSame('2026-12-01', $events[0]->metadata['from']);
        $this->assertSame('2026-12-24', $events[1]->metadata['to']);
        $this->assertStringNotContainsString('private', $events->toJson());
        $this->assertSame('Administration', AuditModule::Reports->category());
    }
}
