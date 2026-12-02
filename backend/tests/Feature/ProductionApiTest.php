<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\OperationalNotification;
use App\Models\Production;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_records_own_station_draft_and_uses_production_payload_terms(): void
    {
        [$station, $item, $recorder] = $this->context();
        $other = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        Sanctum::actingAs($recorder);

        $response = $this->postJson('/api/productions', [
            'stationId' => $other->id,
            'productionNote' => 'Morning batch',
            'items' => [['itemId' => $item->id, 'quantity' => '5.25']],
        ])->assertCreated()
            ->assertJsonPath('production.status', Production::STATUS_DRAFT)
            ->assertJsonPath('production.station.id', $station->id)
            ->assertJsonPath('production.items.0.quantityReported', '5.25')
            ->assertJsonMissingPath('production.items.0.quantitySent');

        $this->assertStringStartsWith('PRD-', $response->json('production.productionNumber'));
        $this->assertDatabaseCount('station_items', 0);
    }

    public function test_submission_is_exactly_once_freezes_draft_and_notifies_same_station_costing(): void
    {
        [$station, $item, $recorder] = $this->context();
        $costing = User::factory()->costing()->create(['station_id' => $station->id]);
        $production = $this->draft($station, $item, $recorder, '4.00');

        $this->postJson("/api/productions/{$production->id}/submit")
            ->assertOk()->assertJsonPath('production.status', Production::STATUS_PENDING_CONFIRMATION);
        $this->postJson("/api/productions/{$production->id}/submit")->assertConflict();
        $this->putJson("/api/productions/{$production->id}", [
            'items' => [['itemId' => $item->id, 'quantity' => '6.00']],
        ])->assertConflict();

        $this->assertDatabaseHas('operational_notifications', [
            'recipient_user_id' => $costing->id,
            'type' => 'PRODUCTION_SUBMITTED',
            'related_entity_type' => 'production',
        ]);
        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_costing_confirms_actual_quantity_once_and_posts_production_movement(): void
    {
        [$station, $item, $recorder] = $this->context();
        $production = $this->submitted($station, $item, $recorder, '5.00');
        $line = $production->items()->firstOrFail();
        $costing = User::factory()->costing()->create(['station_id' => $station->id]);
        Sanctum::actingAs($costing);
        $payload = ['confirmationNote' => 'Verified', 'items' => [[
            'id' => $line->id,
            'quantityConfirmed' => '4.00',
            'confirmationNote' => 'One short',
        ]]];

        $this->postJson("/api/productions/{$production->id}/confirm", $payload)
            ->assertOk()
            ->assertJsonPath('production.status', Production::STATUS_CONFIRMED_WITH_VARIANCE)
            ->assertJsonPath('production.items.0.quantityConfirmed', '4.00')
            ->assertJsonPath('production.items.0.variance', '-1.00');
        $this->postJson("/api/productions/{$production->id}/confirm", $payload)->assertConflict();

        $this->assertDatabaseHas('station_items', ['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '4.00']);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'PRODUCTION', 'reference_type' => 'production_item', 'quantity_change' => '4.00']);
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $recorder->id, 'type' => 'PRODUCTION_CONFIRMED']);
        $this->assertSame('4.00', StationItem::query()->firstOrFail()->quantity);
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    public function test_exact_variance_rules_preserve_zero_short_match_and_over_behavior(): void
    {
        [$station, $item, $recorder] = $this->context();
        $costing = User::factory()->costing()->create(['station_id' => $station->id]);
        $production = $this->submitted($station, $item, $recorder, '10.00');
        $line = $production->items()->firstOrFail();
        Sanctum::actingAs($costing);

        $this->postJson("/api/productions/{$production->id}/confirm", ['items' => [[
            'id' => $line->id, 'quantityConfirmed' => '0.00', 'confirmationNote' => 'No accepted output',
        ]]])->assertOk()
            ->assertJsonPath('production.items.0.result', 'SHORT')
            ->assertJsonPath('production.items.0.variance', '-10.00');
        $this->assertDatabaseCount('inventory_movements', 0);

        foreach ([['10.00', 'MATCH', null], ['10.01', 'OVER', 'One over']] as [$confirmed, $result, $note]) {
            $next = $this->submitted($station, $item, $recorder, '10.00');
            Sanctum::actingAs($costing);
            $this->postJson("/api/productions/{$next->id}/confirm", ['items' => [[
                'id' => $next->items()->firstOrFail()->id,
                'quantityConfirmed' => $confirmed,
                'confirmationNote' => $note,
            ]]])->assertOk()->assertJsonPath('production.items.0.result', $result);
        }
    }

    public function test_variance_requires_a_meaningful_item_note_and_rolls_back(): void
    {
        [$station, $item, $recorder] = $this->context();
        $production = $this->submitted($station, $item, $recorder, '5.00');
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));

        $this->postJson("/api/productions/{$production->id}/confirm", ['items' => [[
            'id' => $production->items()->firstOrFail()->id,
            'quantityConfirmed' => '4.00',
            'confirmationNote' => '   ',
        ]]])->assertUnprocessable()->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertSame(Production::STATUS_PENDING_CONFIRMATION, $production->fresh()->status);
    }

    public function test_role_station_and_owner_authorization_match_production_business_rule(): void
    {
        [$station, $item, $recorder] = $this->context();
        $production = $this->submitted($station, $item, $recorder, '2.00');
        $line = $production->items()->firstOrFail();
        $payload = ['items' => [['id' => $line->id, 'quantityConfirmed' => '2.00']]];

        Sanctum::actingAs($recorder);
        $this->postJson("/api/productions/{$production->id}/confirm", $payload)->assertForbidden();
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        $this->getJson('/api/productions')->assertForbidden();
        $this->postJson("/api/productions/{$production->id}/confirm", $payload)->assertForbidden();
        Sanctum::actingAs(User::factory()->endUser()->create(['station_id' => $station->id]));
        $this->getJson('/api/productions')->assertForbidden();
        Sanctum::actingAs(User::factory()->accounting()->create(['station_id' => $station->id]));
        $this->getJson('/api/productions')->assertForbidden();

        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $otherStation->id]));
        $this->getJson("/api/productions/{$production->id}")->assertNotFound();
        $this->postJson("/api/productions/{$production->id}/confirm", $payload)->assertNotFound();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson("/api/productions/{$production->id}")->assertOk();
    }

    public function test_legacy_storage_rows_are_exposed_with_production_statuses_without_data_copy(): void
    {
        [$station, $item, $recorder] = $this->context();
        $id = DB::table('item_deliveries')->insertGetId([
            'delivery_number' => 'DEL-LEGACY-1', 'status' => 'RECEIVED_WITH_VARIANCE',
            'station_id' => $station->id, 'delivered_by_id' => $recorder->id,
            'delivered_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('item_delivery_items')->insert([
            'item_delivery_id' => $id, 'item_id' => $item->id, 'item_code' => $item->item_code,
            'item_name' => $item->name, 'unit' => $item->units_backup, 'quantity_sent' => '3.00',
            'quantity_received' => '2.00', 'receiver_note' => 'Legacy variance', 'created_at' => now(), 'updated_at' => now(),
        ]);

        Sanctum::actingAs($recorder);
        $this->getJson("/api/productions/{$id}")
            ->assertOk()
            ->assertJsonPath('production.productionNumber', 'DEL-LEGACY-1')
            ->assertJsonPath('production.status', Production::STATUS_CONFIRMED_WITH_VARIANCE)
            ->assertJsonPath('production.items.0.quantityReported', '3.00')
            ->assertJsonPath('production.items.0.quantityConfirmed', '2.00');
        $this->assertDatabaseHas('item_deliveries', ['id' => $id, 'status' => 'RECEIVED_WITH_VARIANCE']);
    }

    public function test_product_approval_gate_remains_enforced_for_production(): void
    {
        [$station, , $recorder] = $this->context();
        $pending = Item::query()->create([
            'item_code' => 'PENDING', 'name' => 'Pending Product', 'units_backup' => 'pcs', 'unit' => 'pcs',
            'price' => '1.00', 'approval_status' => Item::APPROVAL_PENDING, 'created_by_id' => $recorder->id,
            'requested_by_station_id' => $station->id,
        ]);
        Sanctum::actingAs($recorder);

        $this->postJson('/api/productions', ['items' => [['itemId' => $pending->id, 'quantity' => '1.00']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
    }

    public function test_history_search_and_direct_access_are_scoped_before_results(): void
    {
        [$station, $item, $recorder] = $this->context();
        $own = $this->submitted($station, $item, $recorder, '2.00');
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $otherRecorder = User::factory()->production()->create(['station_id' => $otherStation->id]);
        $foreign = $this->submitted($otherStation, $item, $otherRecorder, '3.00');

        Sanctum::actingAs($recorder);
        $this->getJson('/api/productions?search='.$foreign->delivery_number)
            ->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/productions/{$foreign->id}")->assertNotFound();
        $this->getJson('/api/productions?search='.$own->delivery_number)
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own->id);

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->getJson('/api/productions')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own->id);
        $this->getJson("/api/productions/{$foreign->id}")->assertNotFound();
    }

    public function test_notifications_are_recipient_scoped_and_expose_production_status(): void
    {
        [$station, $item, $recorder] = $this->context();
        $costing = User::factory()->costing()->create(['station_id' => $station->id]);
        $otherCosting = User::factory()->costing()->create(['station_id' => $station->id]);
        $production = $this->submitted($station, $item, $recorder, '2.00');
        $notice = OperationalNotification::query()->where('recipient_user_id', $costing->id)->firstOrFail();

        Sanctum::actingAs($costing);
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('data.0.production_status', Production::STATUS_PENDING_CONFIRMATION);
        $this->patchJson("/api/notifications/{$notice->id}/read")->assertOk();
        $this->assertNotNull($notice->fresh()->read_at);

        Sanctum::actingAs($otherCosting);
        $this->patchJson("/api/notifications/{$notice->id}/read")->assertNotFound();
        $this->assertSame(Production::STATUS_PENDING_CONFIRMATION, $production->fresh()->status);
    }

    /** @return array{Station, Item, User} */
    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main Gate', 'location' => 'Main']);
        $item = Item::query()->create([
            'item_code' => 'PRD-ITEM', 'name' => 'Bread', 'units_backup' => 'pcs', 'unit' => 'pcs',
            'price' => '25.00', 'approval_status' => Item::APPROVAL_APPROVED,
        ]);

        return [$station, $item, User::factory()->production()->create(['station_id' => $station->id])];
    }

    private function draft(Station $station, Item $item, User $recorder, string $quantity): Production
    {
        Sanctum::actingAs($recorder);
        $id = $this->postJson('/api/productions', [
            'stationId' => $station->id,
            'items' => [['itemId' => $item->id, 'quantity' => $quantity]],
        ])->assertCreated()->json('production.id');

        return Production::query()->findOrFail($id);
    }

    private function submitted(Station $station, Item $item, User $recorder, string $quantity): Production
    {
        $production = $this->draft($station, $item, $recorder, $quantity);
        $this->postJson("/api/productions/{$production->id}/submit")->assertOk();

        return $production->fresh();
    }
}
