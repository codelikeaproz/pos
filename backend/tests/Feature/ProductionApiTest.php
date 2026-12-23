<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\OperationalNotification;
use App\Models\Price;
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

        $this->assertMatchesRegularExpression('/^PRD\d{14,}$/', $response->json('production.productionNumber'));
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

    public function test_saved_quantity_revision_can_be_submitted_and_an_old_revision_cannot(): void
    {
        [$station, $item, $recorder] = $this->context();
        $production = $this->draft($station, $item, $recorder, '20.00');
        Sanctum::actingAs($recorder);
        $url = "/api/productions/{$production->id}";

        $this->putJson($url, ['draftRevision' => 0, 'items' => []])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame('20.00', $production->items()->sole()->quantity_sent);

        $saved = $this->putJson($url, [
            'draftRevision' => 0,
            'items' => [['itemId' => $item->id, 'quantity' => '10.00']],
        ])->assertOk()
            ->assertJsonPath('production.draftRevision', 1)
            ->assertJsonPath('production.items.0.quantityReported', '10.00');

        $this->postJson("{$url}/submit", ['draftRevision' => 0])->assertConflict();
        $this->assertSame(Production::STATUS_DRAFT, $production->fresh()->status);
        $this->postJson("{$url}/submit", ['draftRevision' => $saved->json('production.draftRevision')])
            ->assertOk()
            ->assertJsonPath('production.status', Production::STATUS_PENDING_CONFIRMATION)
            ->assertJsonPath('production.items.0.quantityReported', '10.00');
    }

    public function test_draft_removal_requires_current_revision_and_authorized_draft(): void
    {
        [$station, $item, $recorder] = $this->context();
        $draft = $this->draft($station, $item, $recorder, '20.00');
        $submitted = $this->submitted($station, $item, $recorder, '20.00');
        $url = "/api/productions/{$draft->id}";

        Sanctum::actingAs(User::factory()->production()->create(['station_id' => $station->id]));
        $this->deleteJson($url, ['draftRevision' => 0])->assertNotFound();

        Sanctum::actingAs($recorder);
        $this->deleteJson($url, ['draftRevision' => 1])->assertConflict();
        $this->deleteJson("/api/productions/{$submitted->id}", ['draftRevision' => 0])->assertConflict();
        $this->deleteJson($url, ['draftRevision' => 0])->assertOk();
        $this->assertDatabaseMissing('item_deliveries', ['id' => $draft->id]);
        $this->assertDatabaseMissing('item_delivery_items', ['item_delivery_id' => $draft->id]);
        $this->assertDatabaseHas('item_deliveries', ['id' => $submitted->id]);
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
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $recorder->id, 'type' => 'PRODUCTION_CONFIRMED_WITH_VARIANCE']);
        $this->assertDatabaseCount('operational_notifications', 1);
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
        $event = AuditLog::query()->where('event_key', "production:{$production->id}:confirmed")->sole();
        $this->assertSame('SHORT', $event->new_values['lines'][0]['result']);
        $this->assertSame('0.00', $event->new_values['lines'][0]['confirmed']);
        $this->assertNull($event->new_values['lines'][0]['movement_id']);
        $this->assertDatabaseCount('inventory_movements', 0);

        foreach ([['10.00', 'MATCH', null], ['10.01', 'OVER', 'One over']] as [$confirmed, $result, $note]) {
            $next = $this->submitted($station, $item, $recorder, '10.00');
            Sanctum::actingAs($costing);
            $this->postJson("/api/productions/{$next->id}/confirm", ['items' => [[
                'id' => $next->items()->firstOrFail()->id,
                'quantityConfirmed' => $confirmed,
                'confirmationNote' => $note,
            ]]])->assertOk()->assertJsonPath('production.items.0.result', $result);
            $event = AuditLog::query()->where('event_key', "production:{$next->id}:confirmed")->sole();
            $this->assertSame($result, $event->new_values['lines'][0]['result']);
            $this->assertSame($confirmed, $event->new_values['lines'][0]['confirmed']);
            $this->assertSame($result === 'MATCH' ? AuditAction::Confirmed : AuditAction::ConfirmedWithVariance, $event->action);
        }
    }

    public function test_multi_line_confirmation_keeps_independent_units_and_one_audit_event(): void
    {
        [$station, $item, $recorder] = $this->context();
        $other = Item::query()->create(['item_code' => 'CUP-AUDIT', 'name' => 'Rice', 'units_backup' => 'CUP', 'unit' => '1']);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $other->id, 'amount' => '20.00', 'is_active' => true]);
        $production = $this->submitted($station, $item, $recorder, '2.00');
        $first = $production->items()->sole();
        $second = $production->items()->create(['item_id' => $other->id, 'item_code' => $other->item_code,
            'item_name' => $other->name, 'unit' => $other->units_backup, 'quantity_sent' => '1.00']);
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->postJson("/api/productions/{$production->id}/confirm", ['items' => [
            ['id' => $first->id, 'quantityConfirmed' => '2.00'],
            ['id' => $second->id, 'quantityConfirmed' => '1.25', 'confirmationNote' => 'Extra output'],
        ]])->assertOk();

        $event = AuditLog::query()->where('event_key', "production:{$production->id}:confirmed")->sole();
        $lines = collect($event->new_values['lines'])->keyBy('line_id');
        $this->assertCount(2, $lines);
        $this->assertSame($first->unit, $lines[$first->id]['unit']);
        $this->assertSame('CUP', $lines[$second->id]['unit']);
        $this->assertSame('0.25', $lines[$second->id]['variance']);
        $this->assertSame('OVER', $lines[$second->id]['result']);
        $this->assertDatabaseCount('inventory_movements', 2);
        $this->assertDatabaseCount('audit_logs', 3);
        $this->assertSame([AuditAction::Created, AuditAction::Submitted, AuditAction::ConfirmedWithVariance],
            AuditLog::query()->orderBy('id')->get()->pluck('action')->all());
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

    public function test_costing_approves_pending_product_and_confirms_with_its_station_price(): void
    {
        [$station, $item, $recorder] = $this->context(priced: false);
        $other = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $item->update(['approval_status' => Item::APPROVAL_PENDING, 'created_by_id' => $recorder->id, 'requested_by_station_id' => $station->id]);
        $production = $this->submitted($station, $item, $recorder, '20.00');
        Price::query()->create(['station_id' => $other->id, 'item_id' => $item->id, 'amount' => '180.00', 'is_active' => true]);
        $path = "/api/productions/{$production->id}";
        $line = $production->items()->firstOrFail();
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->getJson($path)->assertOk()->assertJsonPath('production.items.0.currentSellingPrice', null);
        $this->postJson("/api/items/{$item->id}/approve")->assertOk();
        $this->postJson("$path/confirm", ['items' => [['id' => $line->id, 'quantityConfirmed' => '20.00']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame(Production::STATUS_PENDING_CONFIRMATION, $production->fresh()->status);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->postJson('/api/prices', ['item_id' => $item->id, 'station_id' => $station->id, 'amount' => '120.00'])->assertCreated();
        $this->getJson($path)->assertOk()->assertJsonPath('production.items.0.currentSellingPrice', '120.00');
        $this->postJson("$path/confirm", ['items' => [[
            'id' => $line->id, 'quantityConfirmed' => '18.00', 'confirmationNote' => 'Two short', 'quantityReported' => '90.00',
        ]], 'station_id' => $other->id])->assertOk()
            ->assertJsonPath('production.items.0.quantityReported', '20.00')
            ->assertJsonPath('production.items.0.variance', '-2.00');
        $this->assertDatabaseHas('station_items', ['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '18.00']);
        $this->assertDatabaseMissing('station_items', ['station_id' => $other->id, 'item_id' => $item->id]);
        $this->assertDatabaseCount('prices', 2);
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    public function test_unit_change_and_inactive_product_block_confirmation(): void
    {
        [$station, $item, $recorder] = $this->context();
        DB::table('items')->where('id', $item->id)->update(['units_backup' => 'pcs']);
        $production = $this->submitted($station, $item, $recorder, '10.00');
        $path = "/api/productions/{$production->id}";
        $payload = ['items' => [['id' => $production->items()->firstOrFail()->id, 'quantityConfirmed' => '10.00']]];
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => null]));
        $this->getJson($path)->assertConflict();
        $this->postJson("$path/confirm", $payload)->assertConflict();
        Sanctum::actingAs(User::factory()->admin()->create());
        $item->update(['units_backup' => 'kg']);
        $this->postJson("$path/confirm", $payload)->assertUnprocessable()->assertJsonValidationErrors('items');
        $item->update(['units_backup' => 'pcs', 'is_active' => false]);
        $this->postJson("$path/confirm", $payload)->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('station_items', 0);
        $item->update(['is_active' => true]);
        $this->postJson("$path/confirm", $payload)->assertOk()->assertJsonPath('production.items.0.unit', 'pcs');
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    public function test_confirmation_rejects_nonpositive_and_conflicting_prices_without_posting_stock(): void
    {
        [$station, $item, $recorder] = $this->context(priced: false);
        $production = $this->submitted($station, $item, $recorder, '2.00');
        $line = $production->items()->sole();
        $path = "/api/productions/{$production->id}";
        $payload = ['items' => [['id' => $line->id, 'quantityConfirmed' => '2.00']]];
        Sanctum::actingAs(User::factory()->admin()->create());
        $price = $item->prices()->create(['station_id' => $station->id, 'amount' => '0.00', 'is_active' => true]);

        foreach (['0.00', '-0.01'] as $amount) {
            $price->update(['amount' => $amount]);
            $this->getJson($path)->assertOk()->assertJsonPath('production.items.0.currentSellingPrice', null);
            $this->postJson("$path/confirm", $payload)->assertUnprocessable()->assertJsonValidationErrors('items');
        }

        $price->update(['amount' => '25.00']);
        $other = $item->prices()->create(['station_id' => $station->id, 'amount' => '26.00', 'is_active' => true]);
        $this->getJson($path)->assertOk()->assertJsonPath('production.items.0.priceConflict', true);
        $this->postJson("$path/confirm", $payload)->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertNull($line->fresh()->quantity_received);
        $this->assertSame(Production::STATUS_PENDING_CONFIRMATION, $production->fresh()->status);
        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);

        $other->update(['is_active' => false]);
        $this->postJson("$path/confirm", $payload)->assertOk();
        Sanctum::actingAs(User::factory()->endUser()->create(['station_id' => $station->id]));
        $this->getJson('/api/pos/items')->assertOk()->assertJsonPath('data.0.id', $item->id)->assertJsonPath('data.0.pos_shortcut', null);
    }

    public function test_production_stock_overflow_rolls_back_all_lines(): void
    {
        [$station, $item, $recorder] = $this->context();
        $other = $item->replicate();
        $other->item_code = 'OVERFLOW';
        $other->save();
        $other->prices()->create(['station_id' => $station->id, 'amount' => '25.00', 'is_active' => true]);
        StationItem::query()->create(['station_id' => $station->id, 'item_id' => $other->id, 'quantity' => '9999999999.99']);
        Sanctum::actingAs($recorder);
        $draft = $this->postJson('/api/productions', ['items' => [
            ['itemId' => $item->id, 'quantity' => '0.01'], ['itemId' => $other->id, 'quantity' => '0.01'],
        ]])->assertCreated()->json('production');
        $path = "/api/productions/{$draft['id']}";
        $this->postJson("$path/submit")->assertOk();
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->postJson("$path/confirm", ['items' => array_map(fn ($line) => [
            'id' => $line['id'], 'quantityConfirmed' => '0.01',
        ], $draft['items'])])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('station_items', 1);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseHas('item_deliveries', ['id' => $draft['id'], 'status' => Production::STATUS_PENDING_CONFIRMATION]);
        $this->assertDatabaseMissing('operational_notifications', ['type' => 'PRODUCTION_CONFIRMED']);
        $this->assertDatabaseMissing('operational_notifications', ['type' => 'PRODUCTION_CONFIRMED_WITH_VARIANCE']);
    }

    public function test_movement_failure_rolls_back_stock_and_confirmation(): void
    {
        [$station, $item, $recorder] = $this->context();
        $production = $this->submitted($station, $item, $recorder, '2.00');
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $line = $production->items()->sole();
        $event = 'eloquent.creating: '.InventoryMovement::class;
        $events = InventoryMovement::getEventDispatcher();
        $events->listen($event, static fn () => throw new \RuntimeException('Simulated posting failure'));
        try {
            $this->postJson("/api/productions/{$production->id}/confirm", ['items' => [
                ['id' => $line->id, 'quantityConfirmed' => '2.00'],
            ]])->assertServerError();
        } finally {
            $events->forget($event);
        }
        $this->assertNull($line->fresh()->quantity_received);
        $this->assertSame(Production::STATUS_PENDING_CONFIRMATION, $production->fresh()->status);
        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseMissing('operational_notifications', ['type' => 'PRODUCTION_CONFIRMED']);
    }

    public function test_produced_stock_can_sell_out_and_restock_at_same_price(): void
    {
        [$station, $item, $recorder] = $this->context();
        $costing = User::factory()->costing()->create(['station_id' => $station->id]);
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);
        $production = $this->submitted($station, $item, $recorder, '2.25');
        Sanctum::actingAs($costing);
        $this->postJson("/api/productions/{$production->id}/confirm", ['items' => [[
            'id' => $production->items()->firstOrFail()->id, 'quantityConfirmed' => '2.25',
        ]]])->assertOk();
        Sanctum::actingAs($cashier);
        $sale = ['items' => [['itemId' => $item->id, 'quantity' => '2.25', 'expectedUnitPrice' => '25.00']], 'paymentMethod' => 'cash', 'cashReceived' => '100.00'];
        $this->getJson('/api/pos/items')->assertOk()->assertJsonPath('data.0.price', '25.00');
        $this->postJson('/api/pos/checkout', $sale)->assertCreated();
        $this->postJson('/api/pos/checkout', $sale)->assertUnprocessable();
        $this->assertSame('0.00', StationItem::query()->sole()->quantity);
        $this->assertDatabaseHas('order_items', ['item_id' => $item->id, 'unit_price' => '25.00', 'quantity' => '2.25']);

        $restock = $this->submitted($station, $item, $recorder, '0.75');
        Sanctum::actingAs($costing);
        $this->postJson("/api/productions/{$restock->id}/confirm", ['items' => [[
            'id' => $restock->items()->firstOrFail()->id, 'quantityConfirmed' => '0.75',
        ]]])->assertOk();
        $this->assertSame('0.75', StationItem::query()->sole()->quantity);
        $this->assertDatabaseCount('prices', 1);
        $this->assertDatabaseCount('inventory_movements', 3);
    }

    public function test_role_station_and_owner_authorization_match_production_business_rule(): void
    {
        [$station, $item, $recorder] = $this->context();
        $production = $this->submitted($station, $item, $recorder, '2.00');
        $line = $production->items()->firstOrFail();
        $payload = ['items' => [['id' => $line->id, 'quantityConfirmed' => '2.00']]];

        Sanctum::actingAs($recorder);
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
            'delivered_at' => '2026-12-08 16:30:00', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('item_delivery_items')->insert([
            'item_delivery_id' => $id, 'item_id' => $item->id, 'item_code' => $item->item_code,
            'item_name' => $item->name, 'unit' => $item->units_backup, 'quantity_sent' => '3.00',
            'quantity_received' => '2.00', 'receiver_note' => 'Legacy variance', 'created_at' => now(), 'updated_at' => now(),
        ]);

        Sanctum::actingAs($recorder);
        $this->getJson('/api/productions')->assertOk()
            ->assertJsonPath('meta.date_range', ['from' => '2026-12-09', 'to' => '2026-12-09']);
        $this->getJson("/api/productions/{$id}")
            ->assertOk()
            ->assertJsonPath('production.productionNumber', 'DEL-LEGACY-1')
            ->assertJsonPath('production.status', Production::STATUS_CONFIRMED_WITH_VARIANCE)
            ->assertJsonPath('production.items.0.quantityReported', '3.00')
            ->assertJsonPath('production.items.0.quantityConfirmed', '2.00');
        $this->assertDatabaseHas('item_deliveries', ['id' => $id, 'status' => 'RECEIVED_WITH_VARIANCE']);
    }

    public function test_own_pending_product_can_be_reported_but_cannot_post_inventory_before_approval(): void
    {
        [$station, , $recorder] = $this->context();
        $pending = Item::query()->create([
            'item_code' => 'PENDING', 'name' => 'Pending Product', 'units_backup' => 'pcs', 'unit' => 'pcs',
            'price' => '1.00', 'approval_status' => Item::APPROVAL_PENDING, 'created_by_id' => $recorder->id,
            'requested_by_station_id' => $station->id,
        ]);
        Sanctum::actingAs($recorder);

        $payload = ['productionDate' => '2026-01-01', 'items' => [['itemId' => $pending->id, 'quantity' => '1.00']]];
        $other = User::factory()->production()->create(['station_id' => $station->id]);
        Sanctum::actingAs($other);
        $this->postJson('/api/productions', $payload)->assertUnprocessable()->assertJsonValidationErrors('items');

        Sanctum::actingAs($recorder);
        $draft = $this->postJson('/api/productions', $payload)->assertCreated()
            ->assertJsonPath('production.productionDate', '2026-01-01')
            ->assertJsonPath('production.items.0.approvalStatus', 'PENDING')->json('production');
        $this->postJson("/api/productions/{$draft['id']}/submit")->assertOk();
        $this->assertDatabaseCount('inventory_movements', 0);

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->postJson("/api/productions/{$draft['id']}/confirm", [
            'items' => [['id' => $draft['items'][0]['id'], 'quantityConfirmed' => '1.00']],
        ])->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('station_items', 0);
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
        $foreign = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        User::factory()->costing()->create(['station_id' => $foreign->id]);
        User::factory()->costing()->create(['station_id' => $station->id, 'is_active' => false]);
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $foreignManager = User::factory()->manager()->create(['station_id' => $foreign->id]);
        $production = $this->draft($station, $item, $recorder, '2.00');
        $this->assertDatabaseCount('operational_notifications', 0);
        $this->postJson("/api/productions/{$production->id}/submit")->assertOk()->assertJsonPath('warning', null);
        $this->postJson("/api/productions/{$production->id}/submit")->assertConflict();
        $this->assertDatabaseCount('operational_notifications', 3);
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $manager->id, 'type' => 'PRODUCTION_SUBMITTED']);
        $this->assertDatabaseMissing('operational_notifications', ['recipient_user_id' => $foreignManager->id]);
        $notice = OperationalNotification::query()->where('recipient_user_id', $costing->id)->firstOrFail();

        Sanctum::actingAs($costing);
        $this->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('data.0.production_status', Production::STATUS_PENDING_CONFIRMATION);
        $this->patchJson("/api/notifications/{$notice->id}/read")->assertOk();
        $readAt = $notice->fresh()->read_at;
        $this->patchJson("/api/notifications/{$notice->id}/read")->assertOk();
        $this->assertEquals($readAt, $notice->fresh()->read_at);
        $this->assertNotNull($notice->fresh()->read_at);

        Sanctum::actingAs($otherCosting);
        $this->patchJson("/api/notifications/{$notice->id}/read")->assertNotFound();
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread', 1);
        $this->patchJson('/api/notifications/read-all', ['recipient_user_id' => $recorder->id])->assertOk();
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread', 0);
        $this->assertDatabaseCount('station_items', 0);

        $line = $production->items()->firstOrFail();
        $this->postJson("/api/productions/{$production->id}/confirm", [
            'items' => [['id' => $line->id, 'quantityConfirmed' => '2.00']],
        ])->assertOk();
        $this->assertDatabaseCount('operational_notifications', 5);
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $recorder->id, 'type' => 'PRODUCTION_CONFIRMED']);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('data.0.production_status', Production::STATUS_CONFIRMED);
        $this->patchJson('/api/notifications/read-all')->assertOk();
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $recorder->id, 'read_at' => null]);

        $recorder->update(['station_id' => $foreign->id]);
        Sanctum::actingAs($recorder->fresh());
        $this->getJson('/api/notifications')->assertOk()
            ->assertJsonPath('data.0.related_entity_id', null)
            ->assertJsonPath('data.0.production_status', null)
            ->assertJsonPath('data.0.title', 'Production record unavailable');
        $this->getJson("/api/productions/{$production->id}")->assertNotFound();
    }

    public function test_submission_without_costing_is_available_to_admin(): void
    {
        [$station, $item, $recorder] = $this->context();
        $production = $this->draft($station, $item, $recorder, '2.00');
        $this->postJson("/api/productions/{$production->id}/submit")->assertOk()
            ->assertJsonPath('production.status', Production::STATUS_PENDING_CONFIRMATION)
            ->assertJsonPath('warning', 'No active Costing or Manager user is assigned to this Station. An Admin can still review the submission.');
        $this->assertDatabaseCount('operational_notifications', 0);
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson("/api/productions/{$production->id}")->assertOk();
        $this->patchJson('/api/notifications/read-all')->assertForbidden();
    }

    public function test_legacy_notification_uses_current_status_without_rewriting_history(): void
    {
        [$station, $item, $recorder] = $this->context();
        $production = $this->draft($station, $item, $recorder, '2.00');
        $production->update(['status' => 'RECEIVED_WITH_VARIANCE']);
        $notice = OperationalNotification::query()->create([
            'recipient_user_id' => $recorder->id,
            'type' => 'DELIVERY_RECEIVED',
            'title' => 'Delivery received',
            'message' => 'Historical receipt.',
            'related_entity_type' => 'item_delivery',
            'related_entity_id' => $production->id,
        ]);

        $this->getJson('/api/notifications')->assertOk()
            ->assertJsonPath('data.0.production_status', Production::STATUS_CONFIRMED_WITH_VARIANCE)
            ->assertJsonPath('data.0.related_entity_id', $production->id);
        $this->assertDatabaseHas('operational_notifications', ['id' => $notice->id, 'type' => 'DELIVERY_RECEIVED']);
    }

    /** @return array{Station, Item, User} */
    private function context(bool $priced = true): array
    {
        $station = Station::query()->create(['name' => 'Main Gate', 'location' => 'Main']);
        $item = Item::query()->create([
            'item_code' => 'PRD-ITEM', 'name' => 'Bread', 'units_backup' => 'pcs', 'unit' => 'pcs',
            'price' => '25.00', 'approval_status' => Item::APPROVAL_APPROVED,
        ]);
        if ($priced) {
            $item->prices()->create(['station_id' => $station->id, 'amount' => '25.00', 'is_active' => true]);
        }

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
