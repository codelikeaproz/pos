<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Station;
use App\Models\User;
use App\Services\AuditLogService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\TestCase;

class AuditLogFoundationTest extends TestCase
{
    use DatabaseMigrations;

    public function test_schema_and_committed_audit_preserve_authenticated_actor_and_both_station_snapshots(): void
    {
        $this->assertTrue(Schema::hasColumns('audit_logs', ['created_at', 'event_key', 'old_values', 'new_values', 'metadata']));
        $this->assertFalse(Schema::hasColumn('audit_logs', 'updated_at'));
        $this->assertTrue(Schema::hasIndex('audit_logs', ['event_key'], 'unique'));
        $actorStation = $this->station('Actor station');
        $resource = $this->station('Resource station');
        $actor = User::factory()->admin()->create(['name' => 'Original actor', 'station_id' => $actorStation->id]);
        $this->actingAs($actor);
        $this->travelTo(now('UTC')->startOfSecond());
        $log = DB::transaction(function () use ($resource) {
            $resource->update(['description' => 'Fixture business write']);

            return app(AuditLogService::class)->record(AuditModule::Price, AuditAction::Updated,
                resourceStation: $resource, entityType: AuditEntity::Price, entityId: 42,
                referenceNumber: 'PRICE-42', oldValues: ['selling_price' => '25.00'],
                newValues: ['selling_price' => '30.00'], metadata: ['reason_code' => 'CORRECTION']);
        });

        $actor->update(['name' => 'Changed', 'station_id' => $resource->id, 'role' => UserRole::Manager, 'is_active' => false]);
        $actorStation->update(['name' => 'Renamed actor station']);
        $resource->update(['name' => 'Renamed resource station']);
        $stored = $log->fresh();
        $this->assertSame('Fixture business write', $resource->fresh()->description);
        $this->assertSame($actor->id, $stored->user_id);
        $this->assertSame('Original actor', $stored->user_name);
        $this->assertSame('admin', $stored->user_role);
        $this->assertSame($actorStation->id, $stored->actor_station_id);
        $this->assertSame('Actor station', $stored->actor_station_name);
        $this->assertSame($resource->id, $stored->station_id);
        $this->assertSame('Resource station', $stored->station_name);
        $this->assertSame(AuditModule::Price, $stored->module);
        $this->assertSame(AuditAction::Updated, $stored->action);
        $this->assertSame(AuditEntity::Price, $stored->entity_type);
        $this->assertSame(42, $stored->entity_id);
        $this->assertSame('PRICE-42', $stored->reference_number);
        $this->assertSame(['selling_price' => '25.00'], $stored->old_values);
        $this->assertSame(['selling_price' => '30.00'], $stored->new_values);
        $this->assertSame(['reason_code' => 'CORRECTION'], $stored->metadata);
        $this->assertTrue($stored->created_at->equalTo(now('UTC')));
        $this->expectException(QueryException::class);
        $actorStation->delete();
    }

    public function test_global_events_allow_null_resource_and_only_failed_login_accepts_anonymous_actor(): void
    {
        $service = app(AuditLogService::class);
        $anonymous = $service->record(AuditModule::Authentication, AuditAction::LoginFailed)->fresh();
        $this->assertNull($anonymous->user_id);
        $this->assertNull($anonymous->user_name);
        $this->assertNull($anonymous->actor_station_id);
        $this->expectException(LogicException::class);
        $service->record(AuditModule::Reports, AuditAction::PrintRequested);
    }

    public function test_global_resource_does_not_inherit_actor_station_and_mutations_require_transaction(): void
    {
        $station = $this->station('Assigned');
        $this->actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        $service = app(AuditLogService::class);
        $entry = DB::transaction(fn () => $service->record(AuditModule::CustomerManagement, AuditAction::Updated,
            entityType: AuditEntity::Customer, entityId: 17, newValues: ['is_active' => false]));
        $this->assertSame($station->id, $entry->actor_station_id);
        $this->assertNull($entry->station_id);
        $this->assertSame(['is_active' => false], $entry->fresh()->new_values);
        $this->expectException(LogicException::class);
        $service->record(AuditModule::Price, AuditAction::Updated);
    }

    public function test_payload_does_not_accept_nested_values_secrets_unapproved_metadata_or_floats(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        foreach ([
            [['password' => 'private'], []],
            [['selling_price' => ['token' => 'private']], []],
            [['selling_price' => 30.0], []],
            [[], ['reason' => 'Free text']],
            [[], ['reason_code' => str_repeat('A', 2000)]],
        ] as [$values, $metadata]) {
            try {
                DB::transaction(fn () => app(AuditLogService::class)->record(AuditModule::Price, AuditAction::Updated,
                    newValues: $values, metadata: $metadata));
                $this->fail('An unsupported value was accepted.');
            } catch (InvalidArgumentException $error) {
                $this->assertSame('Audit payload contains an unsupported field or value.', $error->getMessage());
            }
        }
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_atomic_rollbacks_and_event_identity(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $service = app(AuditLogService::class);
        $resource = $this->station('Before');
        $record = fn (AuditAction $action, string $key, string $amount) => $service->record(AuditModule::Refund, $action,
            resourceStation: $resource, entityType: AuditEntity::Refund, entityId: 12,
            newValues: ['amount' => $amount], eventKey: $key);

        try {
            DB::transaction(function () use ($record, $resource) {
                $resource->update(['name' => 'Rolled back']);
                $record(AuditAction::RefundRecorded, 'refund:12:recorded', '10.00');
                throw new RuntimeException('Business failed');
            });
        } catch (RuntimeException $error) {
            $this->assertSame('Business failed', $error->getMessage());
        }
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertSame('Before', $resource->fresh()->name);

        $first = DB::transaction(fn () => $record(AuditAction::RefundRecorded, 'refund:12:recorded', '10.00'));
        $again = DB::transaction(fn () => $record(AuditAction::RefundRecorded, 'refund:12:recorded', '10.00'));
        $this->assertSame($first->id, $again->id);
        try {
            DB::transaction(function () use ($record, $resource) {
                $resource->update(['description' => 'Second business mutation']);
                $record(AuditAction::RefundRecorded, 'refund:12:recorded', '11.00');
            });
            $this->fail('Conflicting identity was accepted.');
        } catch (DomainException $error) {
            $this->assertSame('Audit event key already identifies a different event.', $error->getMessage());
        }
        $this->assertNull($resource->fresh()->description);
        DB::transaction(fn () => $record(AuditAction::RefundHandoverConfirmed, 'refund:12:handover', '10.00'));
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_model_instances_refuse_quiet_changes_and_deletion(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $entry = app(AuditLogService::class)->record(AuditModule::Reports, AuditAction::PrintRequested);
        foreach ([
            fn () => $entry->forceFill(['user_name' => 'Rewritten'])->saveQuietly(),
            fn () => $entry->increment('entity_id'),
            fn () => $entry->deleteQuietly(),
        ] as $change) {
            try {
                $change();
                $this->fail('Audit history was mutable.');
            } catch (LogicException $error) {
                $this->assertSame('Audit logs are append-only.', $error->getMessage());
            }
        }
        $this->assertDatabaseCount(AuditLog::class, 1);
    }

    private function station(string $name): Station
    {
        return Station::query()->create(['name' => $name, 'location' => 'Lab']);
    }
}
