<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\OperationalNotification;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ManagerProductionCostingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_creates_approved_products_and_approves_own_station_requests(): void
    {
        [$station, $other, $manager, $product] = $this->context();
        $peer = User::factory()->production()->create(['station_id' => $station->id]);
        $pending = Item::query()->create([...$this->productInput('PEER'), 'approval_status' => 'PENDING', 'requested_by_station_id' => $station->id, 'created_by_id' => $peer->id]);
        $foreign = Item::query()->create([...$this->productInput('FOREIGN'), 'approval_status' => 'PENDING', 'requested_by_station_id' => $other->id]);
        Sanctum::actingAs($manager);

        $id = $this->postJson('/api/production-product-requests', $this->productInput('OWN'))
            ->assertCreated()->assertJsonPath('item.approval_status', 'PENDING')->assertJsonPath('item.can_edit', true)
            ->assertJsonPath('item.created_by_id', $manager->id)->assertJsonPath('item.requested_by_station_id', $station->id)
            ->assertJsonPath('item.approved_by_id', null)->json('item.id');
        $this->getJson('/api/items')->assertOk()->assertJsonPath('meta.total', 3);
        $this->getJson('/api/items?search=FOREIGN')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/items/{$foreign->id}")->assertNotFound();
        $this->getJson("/api/items/{$product->id}")->assertOk();
        $this->getJson('/api/production-options?item_search=OWN')->assertOk()->assertJsonPath('items.0.id', $id);
        $this->getJson('/api/production-options?item_search=PEER')->assertOk()->assertJsonCount(0, 'items');
        $this->putJson("/api/items/{$product->id}", $this->productInput('CHANGED'))->assertOk()->assertJsonPath('item.item_code', 'CHANGED');
        $this->postJson("/api/items/{$id}/approve")->assertOk()->assertJsonPath('item.approved_by_id', $manager->id);
        $this->postJson("/api/items/{$foreign->id}/approve")->assertNotFound();
        $this->postJson("/api/items/{$pending->id}/approve")->assertOk()
            ->assertJsonPath('item.approval_status', 'APPROVED')->assertJsonPath('item.approved_by_id', $manager->id);
        $this->postJson('/api/production-product-requests', [...$this->productInput('REJECT'), 'initial_selling_price' => '15.00', 'pos_shortcut' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['initial_selling_price', 'pos_shortcut']);
        $this->postJson('/api/items', $this->productInput('DIRECT'))->assertCreated()
            ->assertJsonPath('item.approval_status', 'APPROVED')->assertJsonPath('item.approved_by_id', $manager->id);
        $this->assertDatabaseCount('prices', 0);
        $this->assertDatabaseCount('station_items', 0);
    }

    public function test_manager_price_history_and_active_price_are_station_scoped(): void
    {
        [$station, $other, $manager, $product] = $this->context();
        $own = $product->prices()->create(['station_id' => $station->id, 'amount' => '15.00', 'is_active' => true]);
        $foreign = $product->prices()->create(['station_id' => $other->id, 'amount' => '20.00', 'is_active' => true]);
        Sanctum::actingAs($manager);

        $this->getJson("/api/prices?station_id={$other->id}")->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
        $this->getJson("/api/price-item-options?station_id={$other->id}")->assertOk()
            ->assertJsonPath('station.id', $station->id)->assertJsonPath('items.0.current_price', '15.00');
        $new = $this->postJson('/api/prices', ['station_id' => $other->id, 'item_id' => $product->id, 'amount' => '17.50'])
            ->assertCreated()->assertJsonPath('price.station.id', $station->id)->json('price.id');
        $this->postJson("/api/prices/{$foreign->id}/activate")->assertNotFound();
        $this->postJson("/api/prices/{$own->id}/activate")->assertOk();
        $this->assertDatabaseHas('prices', ['id' => $new, 'is_active' => false]);
        $this->assertTrue($foreign->fresh()->is_active);

        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => null]));
        foreach (['items', 'prices', 'price-item-options', 'productions', 'production-options'] as $route) {
            $this->getJson("/api/{$route}")->assertConflict();
        }
        $this->postJson("/api/prices/{$own->id}/activate")->assertConflict();
    }

    public function test_manager_production_enforces_draft_ownership_and_posts_only_actual_confirmed_quantity(): void
    {
        [$station, $other, $manager, $product] = $this->context();
        $recorder = User::factory()->production()->create(['station_id' => $station->id]);
        $otherRecorder = User::factory()->production()->create(['station_id' => $other->id]);
        $costing = User::factory()->costing()->create(['station_id' => $station->id]);
        $stock = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $product->id, 'quantity' => '10.00']);
        $input = ['stationId' => $other->id, 'items' => [['itemId' => $product->id, 'quantity' => '50.00']]];
        Sanctum::actingAs($recorder);
        $peerDraft = $this->postJson('/api/productions', $input)->assertCreated()->json('production.id');
        $peerPending = $this->postJson('/api/productions', $input)->assertCreated()->json('production.id');
        $this->postJson("/api/productions/{$peerPending}/submit")->assertOk();
        Sanctum::actingAs($otherRecorder);
        $foreign = $this->postJson('/api/productions', $input)->assertCreated()->json('production.id');
        $this->postJson("/api/productions/{$foreign}/submit")->assertOk();

        Sanctum::actingAs($manager);
        $own = $this->postJson('/api/productions', $input)->assertCreated()
            ->assertJsonPath('production.station.id', $station->id)->assertJsonPath('production.recordedBy.id', $manager->id)
            ->assertJsonPath('production.items.0.quantityReported', '50.00')->json('production');
        $id = $own['id'];
        $this->getJson("/api/productions?station_id={$other->id}")->assertOk()->assertJsonPath('meta.total', 3);
        $this->getJson("/api/productions/{$foreign}")->assertNotFound();
        $this->getJson("/api/productions/{$peerDraft}")->assertOk();
        $this->putJson("/api/productions/{$peerDraft}", [...$input, 'draftRevision' => 0])->assertOk()
            ->assertJsonPath('production.recordedBy.id', $recorder->id)->assertJsonPath('production.takenOverById', $manager->id);
        Sanctum::actingAs($recorder);
        $this->putJson("/api/productions/{$peerDraft}", $input)->assertConflict();
        Sanctum::actingAs($manager);
        $this->putJson("/api/productions/{$peerDraft}", [...$input, 'draftRevision' => 0])->assertConflict();
        $this->postJson("/api/productions/{$peerDraft}/submit", ['draftRevision' => 1])->assertOk()->assertJsonPath('production.submittedById', $manager->id);
        $this->putJson("/api/productions/{$id}", [...$input, 'productionNote' => 'Morning'])->assertOk();
        $this->postJson("/api/productions/{$id}/submit")->assertOk()->assertJsonPath('production.status', 'PENDING_CONFIRMATION');
        $own = $this->getJson("/api/productions/{$id}")->assertOk()->json('production');
        $this->postJson("/api/productions/{$id}/confirm", ['items' => [['id' => $own['items'][0]['id'], 'quantityConfirmed' => '50.00']]])->assertUnprocessable()->assertJsonValidationErrors('items');

        $line = $this->getJson("/api/productions/{$peerPending}")->assertOk()->json('production.items.0.id');
        $payload = ['items' => [['id' => $line, 'quantityConfirmed' => '48.00', 'confirmationNote' => 'Two short']]];
        $this->postJson("/api/productions/{$peerPending}/confirm", $payload)->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame('10.00', $stock->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 0);

        $this->postJson('/api/prices', ['item_id' => $product->id, 'amount' => '10.00'])->assertCreated();
        $this->postJson("/api/productions/{$peerPending}/confirm", ['items' => [['id' => $line, 'quantityConfirmed' => '48.00']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson("/api/productions/{$peerPending}/confirm", $payload)->assertOk()
            ->assertJsonPath('production.status', 'CONFIRMED_WITH_VARIANCE')->assertJsonPath('production.confirmedBy.id', $manager->id)
            ->assertJsonPath('production.items.0.variance', '-2.00');
        $this->postJson("/api/productions/{$peerPending}/confirm", $payload)->assertConflict();
        $this->assertSame('58.00', $stock->fresh()->quantity);
        $this->assertDatabaseCount('inventory_movements', 1);
        $this->assertDatabaseHas('inventory_movements', ['type' => 'PRODUCTION', 'reference_id' => $line, 'quantity_change' => '48.00', 'actor_id' => $manager->id]);
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $recorder->id, 'related_entity_id' => $peerPending, 'type' => 'PRODUCTION_CONFIRMED_WITH_VARIANCE']);

        $notice = OperationalNotification::query()->where('recipient_user_id', $costing->id)->firstOrFail();
        $this->patchJson("/api/notifications/{$notice->id}/read")->assertNotFound();
        $this->postJson("/api/productions/{$id}/confirm", ['items' => [['id' => $own['items'][0]['id'], 'quantityConfirmed' => '0.00', 'confirmationNote' => 'No accepted output']]])->assertOk();
        Sanctum::actingAs($manager);
        $this->getJson('/api/notifications')->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('unread', 5)
            ->assertJsonPath('data.0.related_entity_id', $id);
        $this->patchJson('/api/notifications/read-all')->assertOk();
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread', 0);
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    public function test_manager_alone_can_produce_sell_and_collect_credit_at_a_station(): void
    {
        [$station, , $manager] = $this->context();
        Sanctum::actingAs($manager);
        $item = $this->postJson('/api/production-product-requests', $this->productInput('SOLO'))->assertCreated()->json('item.id');
        $this->postJson("/api/items/{$item}/approve")->assertOk()->assertJsonPath('item.approved_by_id', $manager->id);
        $this->putJson("/api/items/{$item}", $this->productInput('SOLO-EDITED'))->assertOk();
        $this->postJson('/api/prices', ['item_id' => $item, 'amount' => '15.00'])->assertCreated();
        $draft = $this->postJson('/api/productions', ['items' => [['itemId' => $item, 'quantity' => '10.00']]])
            ->assertCreated()->json('production');
        $this->postJson("/api/productions/{$draft['id']}/submit")->assertOk()->assertJsonPath('warning', null);
        $this->postJson("/api/productions/{$draft['id']}/confirm", [
            'items' => [['id' => $draft['items'][0]['id'], 'quantityConfirmed' => '10.00']],
        ])->assertOk()->assertJsonPath('production.confirmedBy.id', $manager->id);
        $customer = $this->postJson('/api/customers', [
            'first_name' => 'Test', 'last_name' => 'Buyer', 'address' => 'CMU', 'credit_limit' => '100.00',
        ])->assertCreated()->json('customer.id');
        $sale = ['items' => [['itemId' => $item, 'quantity' => '1.00', 'expectedUnitPrice' => '15.00']]];
        $this->postJson('/api/pos/checkout', $sale + ['paymentMethod' => 'cash', 'cashReceived' => '15.00'])->assertCreated();
        $order = $this->postJson('/api/pos/checkout', $sale + ['paymentMethod' => 'credit', 'customerId' => $customer])
            ->assertCreated()->json('order.id');
        $this->postJson("/api/credit-orders/{$order}/payments", ['amount' => '15.00', 'paid_at' => now('Asia/Manila')->format('Y-m-d H:i:s')])
            ->assertCreated();
        $this->assertDatabaseHas('station_items', ['station_id' => $station->id, 'item_id' => $item, 'quantity' => '8.00']);
        $this->getJson('/api/reports/sales')->assertOk()->assertJsonPath('summary.totalSales', '30.00');
        $this->getJson('/api/reports/cashiers')->assertOk()->assertJsonPath('filters.stationId', $station->id);
    }

    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main Gate', 'location' => 'Main']);
        $other = Station::query()->create(['name' => 'Other Station', 'location' => 'Other']);
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $product = Item::query()->create([...$this->productInput('BREAD'), 'approval_status' => 'APPROVED']);

        return [$station, $other, $manager, $product];
    }

    private function productInput(string $code): array
    {
        return ['item_code' => $code, 'name' => $code, 'units_backup' => 'pcs', 'unit' => 'pcs'];
    }
}
