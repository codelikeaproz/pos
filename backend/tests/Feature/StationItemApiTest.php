<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StationItemApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_station_inventory_requires_admin(): void
    {
        $this->getJson('/api/station-items')->assertUnauthorized();
        Sanctum::actingAs(User::factory()->endUser()->create());
        $this->getJson('/api/station-items')->assertForbidden();
        $this->postJson('/api/station-items', [])->assertForbidden();
    }

    public function test_admin_can_assign_show_update_and_remove_station_item(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $station = $this->station();
        $item = $this->item();
        $response = $this->postJson('/api/station-items', ['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '1.50'])
            ->assertCreated()
            ->assertJsonPath('station_item.quantity', '1.50')
            ->assertJsonPath('station_item.is_low_stock', true)
            ->assertJsonPath('station_item.item.item_code', 'ITM-001');
        $id = $response->json('station_item.id');
        $this->getJson("/api/station-items/{$id}")->assertOk()->assertJsonPath('station_item.station.name', 'Main Station');
        $this->putJson("/api/station-items/{$id}", ['quantity' => '2.75', 'station_id' => 999, 'item_id' => 999])
            ->assertOk()
            ->assertJsonPath('station_item.quantity', '2.75')
            ->assertJsonPath('station_item.is_low_stock', true)
            ->assertJsonPath('station_item.item.id', $item->id)
            ->assertJsonPath('station_item.station.id', $station->id);
        $this->deleteJson("/api/station-items/{$id}")->assertConflict();
        $this->assertDatabaseHas('inventory_movements', ['station_item_id' => $id, 'type' => 'ADJUSTMENT', 'quantity_change' => '1.25']);
        $this->assertDatabaseHas('items', ['id' => $item->id]);
        $this->assertDatabaseHas('stations', ['id' => $station->id]);
    }

    public function test_validation_duplicate_constraint_and_relationship_protection(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $station = $this->station();
        $item = $this->item();
        $payload = ['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '10.00'];
        $this->postJson('/api/station-items', $payload)->assertCreated();
        $this->postJson('/api/station-items', $payload)->assertUnprocessable()->assertJsonValidationErrors('item_id');
        $this->postJson('/api/station-items', [...$payload, 'item_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('item_id');
        $this->postJson('/api/station-items', [...$payload, 'station_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('station_id');
        $this->postJson('/api/station-items', [...$payload, 'item_id' => $this->item('ITM-002', 'Water')->id, 'quantity' => '-1'])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->deleteJson("/api/items/{$item->id}")->assertStatus(405);
        $this->deleteJson("/api/stations/{$station->id}")->assertConflict();
    }

    public function test_low_stock_status_uses_each_items_reorder_point(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $station = $this->station();
        $item = $this->item(reorderPoint: '5.50');
        $response = $this->postJson('/api/station-items', [
            'station_id' => $station->id,
            'item_id' => $item->id,
            'quantity' => '5.50',
        ])->assertCreated()->assertJsonPath('station_item.is_low_stock', true);
        $id = $response->json('station_item.id');

        $this->putJson("/api/station-items/{$id}", ['quantity' => '0.00'])
            ->assertOk()->assertJsonPath('station_item.is_low_stock', false)
            ->assertJsonPath('station_item.stock_status', 'out_of_stock');
        $this->putJson("/api/station-items/{$id}", ['quantity' => '5.49'])
            ->assertOk()->assertJsonPath('station_item.is_low_stock', true);
        $this->putJson("/api/station-items/{$id}", ['quantity' => '5.51'])
            ->assertOk()->assertJsonPath('station_item.is_low_stock', false);
    }

    public function test_filter_search_pagination_and_options(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $station = $this->station();
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        foreach (range(1, 11) as $number) {
            $item = $this->item(sprintf('CODE-%02d', $number), sprintf('Drink %02d', $number), $number === 1 ? 'Special unit' : 'PIECE');
            StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '10.00']);
        }
        StationItem::query()->create(['station_id' => $otherStation->id, 'item_id' => $this->item('OTHER', 'Other Item')->id, 'quantity' => '1.00']);
        $this->getJson("/api/station-items?station_id={$station->id}&page=1")->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11);
        foreach (['Drink 01', 'CODE-01', 'Special unit'] as $term) {
            $this->getJson("/api/station-items?station_id={$station->id}&search=".urlencode($term))->assertOk()->assertJsonCount(1, 'data');
        }
        $this->getJson("/api/station-items?station_id={$station->id}&search=missing")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/station-item-options?item_search=CODE-11')->assertOk()->assertJsonCount(1, 'items')->assertJsonCount(2, 'stations');
    }

    public function test_inventory_summary_aggregates_recorded_movements_without_recalculating_current_balance(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $station = $this->station();
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $item = $this->item();
        $otherItem = $this->item('ITM-002', 'Cake');
        $stationItem = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '7.63']);
        $untouched = StationItem::query()->create(['station_id' => $station->id, 'item_id' => $otherItem->id, 'quantity' => '4.25']);
        $otherBalance = StationItem::query()->create(['station_id' => $otherStation->id, 'item_id' => $item->id, 'quantity' => '99.00']);

        foreach ([
            ['DELIVERY', '10.50'], ['DELIVERY', '1.12'],
            ['SALE', '-2.25'], ['SALE', '-0.37'],
            ['SPOILAGE', '-1.12'], ['SPOILAGE', '-0.50'],
            ['ADJUSTMENT', '0.37'], ['ADJUSTMENT', '-0.12'],
        ] as [$type, $quantity]) {
            InventoryMovement::query()->create(['station_item_id' => $stationItem->id, 'item_id' => $item->id, 'quantity_change' => $quantity, 'type' => $type, 'actor_id' => $admin->id]);
        }
        InventoryMovement::query()->create(['station_item_id' => $otherBalance->id, 'item_id' => $item->id, 'quantity_change' => '-50.00', 'type' => 'SALE', 'actor_id' => $admin->id]);
        InventoryMovement::query()->create(['station_item_id' => $untouched->id, 'item_id' => $otherItem->id, 'quantity_change' => '-1.00', 'type' => 'SALE', 'actor_id' => $admin->id]);

        $response = $this->getJson("/api/station-items?station_id={$station->id}&search=ITM-001")
            ->assertOk()->assertJsonCount(1, 'data');

        $response->assertJsonPath('data.0.current_quantity', '7.63')
            ->assertJsonPath('data.0.recorded_delivered_quantity', '11.62')
            ->assertJsonPath('data.0.recorded_sold_quantity', '2.62')
            ->assertJsonPath('data.0.recorded_spoilage_quantity', '1.62')
            ->assertJsonPath('data.0.reconciled_quantity', '11.87')
            ->assertJsonPath('data.0.stock_status', 'in_stock');

        $this->getJson("/api/station-items?station_id={$station->id}&search=ITM-002")
            ->assertOk()
            ->assertJsonPath('data.0.current_quantity', '4.25')
            ->assertJsonPath('data.0.recorded_delivered_quantity', '0.00')
            ->assertJsonPath('data.0.recorded_sold_quantity', '1.00')
            ->assertJsonPath('data.0.recorded_spoilage_quantity', '0.00')
            ->assertJsonPath('data.0.reconciled_quantity', '5.25');
    }

    private function station(): Station
    {
        return Station::query()->create(['name' => 'Main Station', 'location' => 'Main']);
    }

    private function item(string $code = 'ITM-001', string $name = 'Coke', string $unitsBackup = 'PIECE', string $reorderPoint = '10.00'): Item
    {
        return Item::query()->create(['item_code' => $code, 'name' => $name, 'units_backup' => $unitsBackup, 'unit' => '1', 'reorder_point' => $reorderPoint, 'price' => '10.00']);
    }
}
