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

    public function test_production_request_is_pending_and_cannot_set_approval_metadata_or_activate(): void
    {
        $station = $this->station('First');
        $production = User::factory()->production()->create(['station_id' => $station->id]);
        Sanctum::actingAs($production);

        $this->postJson('/api/items', [...$this->product('BAD'), 'approval_status' => 'APPROVED'])
            ->assertUnprocessable()->assertJsonValidationErrors('approval_status');
        $this->postJson('/api/items', [...$this->product('BAD'), 'requested_by_station_id' => 999])
            ->assertUnprocessable()->assertJsonValidationErrors('requested_by_station_id');

        $response = $this->postJson('/api/items', [...$this->product(), 'is_active' => false])
            ->assertCreated()->assertJsonPath('item.approval_status', 'PENDING')
            ->assertJsonPath('item.created_by_id', $production->id)
            ->assertJsonPath('item.requested_by_station_id', $station->id)
            ->assertJsonPath('item.is_active', true);
        $itemId = $response->json('item.id');
        $this->assertNull(Item::query()->findOrFail($itemId)->approved_at);
        $this->postJson("/api/items/{$itemId}/approve")->assertForbidden();
        $this->putJson("/api/items/{$itemId}", [...$this->product(), 'is_active' => false])
            ->assertOk()->assertJsonPath('item.is_active', true);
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
        foreach (['manager', 'endUser', 'accounting'] as $role) {
            Sanctum::actingAs(User::factory()->{$role}()->create());
            $this->getJson('/api/items')->assertForbidden();
            $this->postJson('/api/items', $this->product($role))->assertForbidden();
        }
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
