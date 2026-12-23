<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\OperationalNotification;
use App\Models\Price;
use App\Models\Production;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class OperationsAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_code_unique_violation_matches_normal_validation_and_rolls_back(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $product = ['item_code' => 'ops-duplicate', 'name' => 'Rice', 'units_backup' => 'CUP', 'unit' => '1'];

        $event = 'eloquent.creating: '.Item::class;
        Event::listen($event, static function (Item $item): void {
            // Simulate a competing insert after request validation using the real unique constraint.
            DB::table('items')->insert($item->getAttributes());
        });
        try {
            $lateDuplicate = $this->postJson('/api/items', $product)->assertUnprocessable()->json();
        } finally {
            Event::forget($event);
        }
        $this->assertDatabaseEmpty('items');
        $this->assertDatabaseEmpty('audit_logs');

        $this->postJson('/api/items', $product)->assertCreated()->assertJsonPath('item.item_code', 'OPS-DUPLICATE');
        $duplicate = $this->postJson('/api/items', array_replace($product, ['item_code' => 'OPS-duplicate']))
            ->assertUnprocessable()->assertJsonValidationErrors('item_code');
        $this->assertSame($duplicate->json(), $lateDuplicate);
        $this->assertDatabaseCount('items', 1);
        $this->assertDatabaseCount('audit_logs', 1);

        $this->postJson('/api/items', array_replace($product, ['item_code' => 'OPS-CORRECTED']))->assertCreated();
        $this->assertDatabaseCount('items', 2);
        $this->assertDatabaseCount('audit_logs', 2);
    }

    public function test_unrelated_product_insert_constraint_is_not_an_item_code_validation_error(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $existing = Item::query()->create(['item_code' => 'OPS-EXISTING', 'name' => 'Rice', 'units_backup' => 'CUP', 'unit' => '1']);
        Event::listen('eloquent.creating: '.Item::class, static function (Item $item) use ($existing): void {
            $item->id = $existing->id;
        });

        $this->postJson('/api/items', ['item_code' => 'OPS-NEW', 'name' => 'Rice', 'units_backup' => 'CUP', 'unit' => '1'])
            ->assertServerError()->assertJsonMissingPath('errors.item_code');
        $this->assertDatabaseCount('items', 1);
        $this->assertDatabaseEmpty('audit_logs');
    }

    public function test_product_and_price_transitions_distinguish_global_and_station_scope(): void
    {
        $station = $this->station();
        $admin = User::factory()->admin()->create(['station_id' => $station->id]);
        Sanctum::actingAs($admin);
        $product = ['item_code' => 'OPS-01', 'name' => 'Rice', 'units_backup' => 'CUP', 'unit' => '1'];
        $fail = true;
        Event::listen('eloquent.creating: '.AuditLog::class, function () use (&$fail): void {
            if ($fail) {
                throw new RuntimeException('Audit unavailable');
            }
        });
        $this->postJson('/api/items', $product)->assertServerError();
        $this->assertDatabaseEmpty('items');
        $fail = false;
        $id = $this->postJson('/api/items', $product)->assertCreated()->json('item.id');
        $item = Item::findOrFail($id);
        $check = AuditLog::query()->where('event_key', "product:$id:created")->sole();
        $this->assertNull($check->station_id);
        $this->assertSame($station->id, $check->actor_station_id);
        $this->assertSame('RICE', $check->new_values['name']);

        $fail = true;
        $this->putJson("/api/items/$id", array_replace($product, ['name' => 'Changed']))->assertServerError();
        $this->putJson("/api/items/$id", $product + ['is_active' => false])->assertServerError();
        $this->assertSame('RICE', $item->fresh()->name);
        $this->assertTrue($item->fresh()->is_active);
        $fail = false;
        foreach ([false, true, false, true] as $active) {
            $this->putJson("/api/items/$id", $product + ['is_active' => $active])->assertOk();
        }
        $this->putJson("/api/items/$id", $product + ['is_active' => true])->assertOk();
        $this->assertDatabaseCount('audit_logs', 5);
        $item->update(['approval_status' => Item::APPROVAL_PENDING, 'requested_by_station_id' => $station->id]);
        $fail = true;
        $this->postJson("/api/items/$id/approve")->assertServerError();
        $this->assertSame(Item::APPROVAL_PENDING, $item->fresh()->approval_status);
        $fail = false;
        $this->postJson("/api/items/$id/approve")->assertOk();
        $this->postJson("/api/items/$id/approve")->assertConflict();
        $approved = AuditLog::query()->where('event_key', "product:$id:approved")->sole();
        $this->assertSame('PENDING', $approved->old_values['approval']);
        $this->assertSame('APPROVED', $approved->new_values['approval']);
        $this->assertSame($station->id, $approved->metadata['origin_station_id']);

        $payload = ['station_id' => $station->id, 'item_id' => $id];
        $a = $this->postJson('/api/prices', $payload + ['amount' => '25.00'])->assertCreated()->json('price.id');
        $fail = true;
        $this->postJson('/api/prices', $payload + ['amount' => '30.00'])->assertServerError();
        $this->assertDatabaseCount('prices', 1);
        $this->assertTrue(Price::findOrFail($a)->is_active);
        $fail = false;
        $b = $this->postJson('/api/prices', $payload + ['amount' => '30.00'])->assertCreated()->json('price.id');
        $created = AuditLog::query()->where('event_key', "price:$b:created")->sole();
        $this->assertSame('25.00', $created->old_values['selling_price']);
        $this->assertSame('30.00', $created->new_values['selling_price']);
        $this->assertSame($station->id, $created->station_id);
        $fail = true;
        $this->postJson("/api/prices/$a/activate")->assertServerError();
        $this->assertTrue(Price::findOrFail($b)->is_active);
        $this->assertFalse(Price::findOrFail($a)->is_active);
        $fail = false;
        foreach ([$a, $b, $a] as $price) {
            $this->postJson("/api/prices/$price/activate")->assertOk();
        }
        $this->postJson("/api/prices/$a/activate")->assertConflict();
        $this->assertDatabaseCount('audit_logs', 11);
    }

    public function test_production_takeover_variance_and_spoilage_keep_exact_stock_and_one_event_per_operation(): void
    {
        $station = $this->station();
        $recorder = User::factory()->production()->create(['station_id' => $station->id]);
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $admin = User::factory()->admin()->create();
        $item = Item::query()->create(['item_code' => 'OPS-01', 'name' => 'Rice', 'units_backup' => 'CUP', 'unit' => '1']);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '25.00', 'is_active' => true]);
        Sanctum::actingAs($recorder);
        $payload = ['items' => [['itemId' => $item->id, 'quantity' => '100.00']]];
        $fail = true;
        Event::listen('eloquent.creating: '.AuditLog::class, function () use (&$fail): void {
            if ($fail) {
                throw new RuntimeException('Audit unavailable');
            }
        });
        $this->postJson('/api/productions', $payload)->assertServerError();
        $this->assertDatabaseEmpty('item_deliveries');
        $this->assertDatabaseEmpty('item_delivery_items');
        $fail = false;
        $id = $this->postJson('/api/productions', $payload)->assertCreated()->json('production.id');
        $production = Production::findOrFail($id);
        Sanctum::actingAs($manager);
        $path = "/api/productions/$id";
        $revision = ['draftRevision' => $production->draft_revision];
        $changes = ['items' => [['itemId' => $item->id, 'quantity' => '99.00']]];
        $fail = true;
        $this->putJson($path, $revision + $changes)->assertServerError();
        $this->assertNull($production->fresh()->taken_over_by_id);
        $this->assertSame('100.00', $production->items()->sole()->quantity_sent);
        $fail = false;
        $this->putJson($path, $revision + $changes)->assertOk();
        $this->putJson($path, $revision + $changes)->assertConflict();
        $edit = AuditLog::query()->where('action', AuditAction::Updated)->sole();
        $this->assertSame('100.00', $edit->old_values['lines'][0]['reported']);
        $this->assertSame('99.00', $edit->new_values['lines'][0]['reported']);
        $takeover = AuditLog::query()->where('action', AuditAction::TakenOver)->sole();
        $this->assertSame($recorder->id, $takeover->old_values['owner_id']);
        $this->assertSame($manager->id, $takeover->user_id);
        $this->assertSame($recorder->id, $edit->old_values['owner_id']);
        $this->assertSame($manager->id, $edit->new_values['owner_id']);
        $submit = ['draftRevision' => $production->fresh()->draft_revision];
        $fail = true;
        $this->postJson("$path/submit", $submit)->assertServerError();
        $this->assertDatabaseEmpty('operational_notifications');
        $this->assertSame(Production::STATUS_DRAFT, $production->fresh()->status);
        $fail = false;
        $this->postJson("$path/submit", $submit)->assertOk();
        $this->assertDatabaseEmpty('station_items');
        $line = $production->items()->sole();
        $confirm = ['items' => [['id' => $line->id, 'quantityConfirmed' => '95.00', 'confirmationNote' => 'Private variance note']]];
        $fail = true;
        $count = OperationalNotification::query()->count();
        $this->postJson("$path/confirm", $confirm)->assertServerError();
        $this->assertNull($line->fresh()->quantity_received);
        $this->assertSame($count, OperationalNotification::query()->count());
        $this->assertDatabaseEmpty('inventory_movements');
        $this->assertDatabaseEmpty('station_items');
        $fail = false;
        $this->postJson("$path/confirm", $confirm)->assertOk();
        $final = AuditLog::query()->where('action', AuditAction::ConfirmedWithVariance)->sole();
        $this->assertSame('-4.00', $final->new_values['lines'][0]['variance']);
        $this->assertSame('SHORT', $final->new_values['lines'][0]['result']);
        $this->assertTrue($final->new_values['lines'][0]['note_recorded']);
        $this->assertSame($manager->id, $final->metadata['submitter_id']);
        $this->assertSame($recorder->id, $final->metadata['recorder_id']);
        $this->assertSame($manager->id, $final->user_id);
        $this->assertSame($production->fresh()->received_at->utc()->format('Y-m-d\TH:i:s\Z'), $final->metadata['confirmed_at']);
        $this->assertDatabaseHas('inventory_movements', ['id' => $final->new_values['lines'][0]['movement_id'], 'reference_id' => $line->id]);
        $this->postJson("$path/confirm", $confirm)->assertConflict();

        $snapshot = $final->getAttributes();
        $station->update(['name' => 'Renamed Station']);
        $manager->update(['name' => 'Renamed Employee', 'role' => 'cashier', 'station_id' => null, 'is_active' => false]);
        $item->update(['name' => 'Renamed Item', 'item_code' => 'NEW-OPS-01', 'units_backup' => 'BOWL']);
        $this->assertSame($snapshot, $final->fresh()->getAttributes());
        $this->assertSame('OPS-01', $final->fresh()->new_values['lines'][0]['item_code']);
        $this->assertSame('100.00', $edit->fresh()->old_values['lines'][0]['reported']);
        $this->assertStringNotContainsString('Private variance note', $final->toJson());

        $stock = StationItem::query()->sole();
        Sanctum::actingAs($admin);
        $fail = true;
        $this->putJson("/api/station-items/{$stock->id}", ['quantity' => '90.00'])->assertServerError();
        $spoilage = ['stationId' => $station->id, 'reason' => 'Private cause', 'items' => [['itemId' => $item->id, 'quantity' => '5.00']]];
        $this->postJson('/api/spoilages', $spoilage)->assertServerError();
        $this->assertDatabaseEmpty('spoilages');
        $this->assertSame('95.00', $stock->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 1);
        $fail = false;
        $this->postJson('/api/spoilages', $spoilage)->assertCreated();
        $spoil = AuditLog::query()->where('module', 'SPOILAGE')->sole();
        $this->assertSame('95.00', $spoil->new_values['lines'][0]['before']);
        $this->assertSame('90.00', $spoil->new_values['lines'][0]['after']);
        $this->assertStringNotContainsString('Private cause', $spoil->toJson());
        $this->putJson("/api/station-items/{$stock->id}", ['quantity' => '90.00'])->assertOk();
        $this->putJson("/api/station-items/{$stock->id}", ['quantity' => '80.00'])->assertOk();
        $adjust = AuditLog::query()->where('module', 'STATION_INVENTORY')->sole();
        $this->assertSame('-10.00', $adjust->new_values['adjustment']);
        $this->assertSame('80.00', $stock->fresh()->quantity);
        $this->assertDatabaseCount('audit_logs', 7);
    }

    private function station(): Station
    {
        return Station::query()->create(['name' => 'Main', 'location' => 'CMU']);
    }
}
