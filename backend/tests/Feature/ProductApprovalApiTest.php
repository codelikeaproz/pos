<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Price;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductApprovalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_can_create_product_without_manual_approval_or_stock(): void
    {
        $station = $this->station('First');
        $production = User::factory()->production()->create(['station_id' => $station->id]);
        Sanctum::actingAs($production);

        $this->postJson('/api/items', [...$this->product('BAD'), 'approval_status' => 'APPROVED'])
            ->assertUnprocessable()->assertJsonValidationErrors('approval_status');
        $this->postJson('/api/items', [...$this->product('BAD'), 'requested_by_station_id' => 999])
            ->assertUnprocessable()->assertJsonValidationErrors('requested_by_station_id');
        $this->postJson('/api/items', [...$this->product('BAD'), 'pos_shortcut' => 14])
            ->assertUnprocessable()->assertJsonValidationErrors('pos_shortcut');

        $response = $this->postJson('/api/items', [...$this->product(), 'is_active' => false])
            ->assertCreated()->assertJsonPath('item.approval_status', 'APPROVED')
            ->assertJsonPath('item.created_by_id', $production->id)
            ->assertJsonPath('item.requested_by_station_id', $station->id)
            ->assertJsonPath('item.is_active', true);
        $itemId = $response->json('item.id');
        $this->assertNull(Item::query()->findOrFail($itemId)->approved_at);
        $this->assertDatabaseCount('prices', 0);
        $this->assertDatabaseCount('station_items', 0);
        $this->postJson("/api/items/{$itemId}/approve")->assertForbidden();
        $this->putJson("/api/items/{$itemId}", [...$this->product(), 'name' => 'Corrected Product', 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('item.name', 'CORRECTED PRODUCT')
            ->assertJsonPath('item.is_active', true)
            ->assertJsonPath('item.can_edit', true);
        $this->putJson("/api/items/{$itemId}", [...$this->product(), 'pos_shortcut' => 14])
            ->assertUnprocessable()->assertJsonValidationErrors('pos_shortcut');

        $draft = $this->postJson('/api/productions', ['items' => [['itemId' => $itemId, 'quantity' => '2.00']]])
            ->assertCreated()->json('production');
        $path = '/api/productions/'.$draft['id'];
        $this->postJson("$path/submit")->assertOk()->assertJsonPath('production.status', 'PENDING_CONFIRMATION');
        $this->assertDatabaseCount('station_items', 0);

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->postJson('/api/prices', ['item_id' => $itemId, 'amount' => '10.00'])->assertCreated();
        $this->postJson("$path/confirm", ['items' => [['id' => $draft['items'][0]['id'], 'quantityConfirmed' => '2.00']]])
            ->assertOk()->assertJsonPath('production.status', 'CONFIRMED');
        $this->assertDatabaseHas('station_items', ['item_id' => $itemId, 'station_id' => $station->id, 'quantity' => '2.00']);
    }

    public function test_costing_and_manager_see_station_shortcuts_and_only_the_production_recorder_can_edit(): void
    {
        $first = $this->station('First');
        $second = $this->station('Second');
        $recorder = User::factory()->production()->create(['station_id' => $first->id]);
        Sanctum::actingAs($recorder);
        $id = $this->postJson('/api/items', $this->product())->assertCreated()->json('item.id');
        $path = "/api/items/{$id}";

        foreach ([[$first, '14'], [$second, '21']] as [$station, $shortcut]) {
            Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
            $this->putJson($path, [...$this->product(), 'pos_shortcut' => $shortcut])->assertOk();
            $this->getJson('/api/items')->assertOk()->assertJsonPath('data.0.pos_shortcut', $shortcut);
            $this->getJson($path)->assertOk()->assertJsonPath('item.pos_shortcut', $shortcut);

            Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
            $this->getJson('/api/items')->assertOk()->assertJsonPath('data.0.pos_shortcut', $shortcut);
            $this->getJson($path)->assertOk()->assertJsonPath('item.pos_shortcut', $shortcut);
        }

        $unassigned = Item::query()->create($this->product('UNASSIGNED'));
        $this->getJson('/api/items?search=UNASSIGNED')->assertOk()
            ->assertJsonPath('data.0.id', $unassigned->id)->assertJsonPath('data.0.pos_shortcut', null);

        Sanctum::actingAs($recorder);
        $this->getJson('/api/items?search='.$this->product()['item_code'])->assertOk()
            ->assertJsonPath('data.0.pos_shortcut', null)->assertJsonPath('data.0.can_edit', true);
        $this->getJson($path)->assertOk()->assertJsonPath('item.pos_shortcut', null);
        $this->getJson("$path?shortcut_station_id={$second->id}")->assertForbidden();
        $this->putJson($path, [...$this->product(), 'name' => 'Typo corrected'])->assertOk();
        $this->assertDatabaseHas('station_item_shortcuts', ['station_id' => $first->id, 'item_id' => $id, 'shortcut' => 14]);

        Sanctum::actingAs(User::factory()->production()->create(['station_id' => $first->id]));
        $this->getJson($path)->assertOk()->assertJsonPath('item.can_edit', false);
        $this->putJson($path, $this->product())->assertForbidden();

        Sanctum::actingAs(User::factory()->production()->create(['station_id' => $second->id]));
        $this->getJson($path)->assertOk()->assertJsonPath('item.pos_shortcut', null)->assertJsonPath('item.can_edit', false);
        $this->putJson($path, $this->product())->assertForbidden();
    }

    public function test_costing_sees_only_own_station_requests_and_approved_catalog(): void
    {
        $first = $this->station('First');
        $second = $this->station('Second');
        $own = $this->pending('OWN', $first);
        $foreign = $this->pending('OTHER', $second);
        $approved = Item::query()->create($this->product('APPROVED'));
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $first->id]));

        $this->getJson('/api/items?search=OTHER')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/items')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson("/api/items/{$foreign->id}")->assertNotFound();
        $this->putJson("/api/items/{$foreign->id}", $this->product('OTHER'))
            ->assertNotFound();
        $this->postJson("/api/items/{$foreign->id}/approve")->assertNotFound();
        $this->postJson("/api/items/{$own->id}/approve")->assertOk()
            ->assertJsonPath('item.approval_status', 'APPROVED');
        $this->assertNotNull($own->fresh()->approved_at);
        $this->postJson("/api/items/{$own->id}/approve")->assertStatus(409);
        $this->getJson("/api/items/{$approved->id}")->assertOk();
    }

    public function test_missing_station_blocks_production_and_costing_workflows(): void
    {
        Sanctum::actingAs(User::factory()->production()->create());
        $this->getJson('/api/items')->assertStatus(409);
        $this->postJson('/api/items', $this->product())->assertStatus(409);
        Sanctum::actingAs(User::factory()->costing()->create());
        $this->getJson('/api/items')->assertStatus(409);
        $this->postJson('/api/items', $this->product())->assertStatus(409);
    }

    public function test_pending_product_is_not_priceable_or_sellable_even_with_stock_and_old_price(): void
    {
        $station = $this->station('First');
        $item = $this->pending('PENDING', $station);
        StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '100.00', 'is_active' => true]);
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/price-item-options')->assertOk()->assertJsonCount(0, 'items');
        $this->postJson('/api/prices', ['station_id' => $station->id, 'item_id' => $item->id, 'amount' => '120.00'])
            ->assertStatus(409);
        Sanctum::actingAs(User::factory()->endUser()->create(['station_id' => $station->id]));
        $this->getJson('/api/pos/items')->assertOk()->assertJsonPath('meta.total', 0);
        $this->postJson('/api/pos/checkout', [
            'items' => [['itemId' => $item->id, 'quantity' => '1.00', 'expectedUnitPrice' => '100.00']],
            'paymentMethod' => 'cash', 'cashReceived' => '100.00',
        ])->assertUnprocessable();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_and_costing_create_approved_products_and_other_roles_cannot_manage_them(): void
    {
        $station = $this->station('First');
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $this->postJson('/api/items', $this->product('COSTING'))
            ->assertCreated()->assertJsonPath('item.approval_status', 'APPROVED');
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson('/api/items', $this->product('ADMIN'))
            ->assertCreated()->assertJsonPath('item.approval_status', 'APPROVED');
        foreach (['endUser', 'accounting'] as $role) {
            Sanctum::actingAs(User::factory()->{$role}()->create());
            $this->getJson('/api/items')->assertForbidden();
            $this->postJson('/api/items', $this->product($role))->assertForbidden();
        }
    }

    public function test_costing_can_create_a_product_with_an_initial_price_at_their_station(): void
    {
        $own = $this->station('Own');
        $other = $this->station('Other');
        Sanctum::actingAs(User::factory()->production()->create(['station_id' => $own->id]));
        $this->postJson('/api/items', [...$this->product(), 'initial_selling_price' => '25.50'])
            ->assertUnprocessable()->assertJsonValidationErrors('initial_selling_price');

        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $own->id]));
        $this->postJson('/api/items', [...$this->product(), 'initial_selling_price' => '25.555'])
            ->assertUnprocessable()->assertJsonValidationErrors('initial_selling_price');
        $this->postJson('/api/items', [...$this->product(), 'initial_selling_price' => '25.50', 'is_active' => false])
            ->assertConflict();
        $this->assertDatabaseCount('items', 0);
        $this->assertDatabaseCount('prices', 0);

        $id = $this->postJson('/api/items', [...$this->product(), 'initial_selling_price' => '25.50', 'station_id' => $other->id])
            ->assertCreated()->assertJsonPath('item.approval_status', 'APPROVED')->json('item.id');
        $this->assertDatabaseHas('prices', ['item_id' => $id, 'station_id' => $own->id, 'amount' => '25.50', 'is_active' => true]);
        $this->assertDatabaseCount('prices', 1);
        $this->assertDatabaseCount('station_items', 0);
    }

    public function test_production_can_find_and_use_products_created_by_costing(): void
    {
        $station = $this->station('Main Gate');
        $otherPending = $this->pending('OTHER', $station);
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $station->id]));
        $coffee = $this->postJson('/api/items', [...$this->product('N-4'), 'name' => 'Coffee'])
            ->assertCreated()->json('item');

        Sanctum::actingAs(User::factory()->production()->create(['station_id' => $station->id]));
        $this->getJson('/api/items?search=Coffee')->assertOk()->assertJsonPath('data.0.id', $coffee['id']);
        $this->getJson('/api/items')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/production-options?item_search=Coffee')
            ->assertOk()->assertJsonPath('items.0.id', $coffee['id']);
        $this->getJson("/api/items/{$otherPending->id}")->assertNotFound();
        $this->putJson("/api/items/{$coffee['id']}", $this->product('N-4'))->assertForbidden();
        $this->postJson('/api/productions', ['items' => [['itemId' => $coffee['id'], 'quantity' => '3.00']]])
            ->assertCreated()->assertJsonPath('production.items.0.itemName', 'COFFEE');
    }

    private function station(string $name): Station
    {
        return Station::query()->create(['name' => $name, 'location' => $name]);
    }

    private function pending(string $code, Station $station): Item
    {
        return Item::query()->create([...$this->product($code), 'approval_status' => 'PENDING',
            'created_by_id' => User::factory()->production()->create(['station_id' => $station->id])->id,
            'requested_by_station_id' => $station->id]);
    }

    private function product(string $code = 'NEW'): array
    {
        return ['item_code' => $code, 'name' => $code.' Product', 'units_backup' => 'PACK', 'unit' => 'PACK'];
    }
}
