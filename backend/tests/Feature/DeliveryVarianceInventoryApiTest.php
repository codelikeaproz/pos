<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemDelivery;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveryVarianceInventoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_mixed_receipt_posts_actual_quantities_and_server_derived_variances(): void
    {
        [$station, $sender, $manager] = $this->context();
        $items = collect([
            ['MATCH', '10.00', '10.00', null, '0.00'],
            ['SHORT', '10.00', '8.00', 'Short shipment', '-2.00'],
            ['OVER', '10.00', '12.00', 'Extra shipment', '2.00'],
            ['ZERO', '5.00', '0.00', 'Nothing arrived', '-5.00'],
            ['DECIMAL', '10.50', '10.25', 'Quarter short', '-0.25'],
        ])->map(fn ($data, $index) => [
            'item' => Item::query()->create(['item_code' => "I{$index}", 'name' => $data[0], 'units_backup' => 'pcs', 'unit' => 'pcs', 'price' => '1.00']),
            'sent' => $data[1], 'received' => $data[2], 'note' => $data[3], 'variance' => $data[4],
        ]);
        $delivery = $this->submitted($station, $sender, $items->map(fn ($row) => ['itemId' => $row['item']->id, 'quantity' => $row['sent']])->all());
        $lines = $delivery->items()->get()->keyBy('item_id');
        Sanctum::actingAs($manager);

        $response = $this->postJson("/api/item-deliveries/{$delivery->id}/receive", [
            'status' => ItemDelivery::STATUS_RECEIVED,
            'stationId' => Station::query()->create(['name' => 'Wrong', 'location' => 'Wrong'])->id,
            'items' => $items->map(fn ($row) => [
                'id' => $lines[$row['item']->id]->id,
                'itemId' => 999999,
                'quantityReceived' => $row['received'],
                'receiverNote' => $row['note'],
                'variance' => '999.00',
                'result' => 'MATCH',
            ])->all(),
        ])->assertOk()->assertJsonPath('delivery.status', ItemDelivery::STATUS_RECEIVED_WITH_VARIANCE);

        foreach ($items as $index => $row) {
            $result = $index === 0 ? 'MATCH' : ($index === 2 ? 'OVER' : 'SHORT');
            $response->assertJsonPath("delivery.items.{$index}.variance", $row['variance'])
                ->assertJsonPath("delivery.items.{$index}.result", $result);
            if ((float) $row['received'] > 0) {
                $this->assertDatabaseHas('station_items', ['station_id' => $station->id, 'item_id' => $row['item']->id, 'quantity' => $row['received']]);
                $this->assertDatabaseHas('inventory_movements', ['item_id' => $row['item']->id, 'type' => 'DELIVERY', 'quantity_change' => $row['received']]);
            } else {
                $this->assertDatabaseMissing('station_items', ['station_id' => $station->id, 'item_id' => $row['item']->id]);
                $this->assertDatabaseMissing('inventory_movements', ['item_id' => $row['item']->id, 'type' => 'DELIVERY']);
            }
        }
        $this->assertDatabaseCount('inventory_movements', 4);
    }

    public function test_existing_station_stock_is_incremented_by_received_not_sent_quantity(): void
    {
        [$station, $sender, $manager] = $this->context();
        $item = Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup', 'price' => '15.00']);
        StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '20.00']);
        $delivery = $this->submitted($station, $sender, [['itemId' => $item->id, 'quantity' => '10.00']]);
        Sanctum::actingAs($manager);

        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", [
            'items' => [['id' => $delivery->items()->firstOrFail()->id, 'quantityReceived' => '7.00', 'receiverNote' => 'Three short']],
        ])->assertOk();

        $this->assertDatabaseHas('station_items', ['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '27.00']);
        $this->assertDatabaseHas('inventory_movements', ['item_id' => $item->id, 'quantity_change' => '7.00', 'type' => 'DELIVERY']);
    }

    public function test_variance_note_must_be_meaningful_while_match_needs_no_note(): void
    {
        [$station, $sender, $manager] = $this->context();
        $item = Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup', 'price' => '15.00']);
        Sanctum::actingAs($manager);

        foreach (['7.00', '12.00', '0.00'] as $received) {
            $delivery = $this->submitted($station, $sender, [['itemId' => $item->id, 'quantity' => '10.00']]);
            Sanctum::actingAs($manager);
            $this->postJson("/api/item-deliveries/{$delivery->id}/receive", [
                'items' => [['id' => $delivery->items()->firstOrFail()->id, 'quantityReceived' => $received, 'receiverNote' => '   ']],
            ])->assertUnprocessable()->assertJsonValidationErrors('items');
        }

        $match = $this->submitted($station, $sender, [['itemId' => $item->id, 'quantity' => '10.00']]);
        Sanctum::actingAs($manager);
        $this->postJson("/api/item-deliveries/{$match->id}/receive", [
            'items' => [['id' => $match->items()->firstOrFail()->id, 'quantityReceived' => '10.00']],
        ])->assertOk()->assertJsonPath('delivery.status', ItemDelivery::STATUS_RECEIVED);
    }

    /** @return array{Station, User, User} */
    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);

        return [$station, User::factory()->production()->create(['station_id' => $station->id]), User::factory()->manager()->create(['station_id' => $station->id])];
    }

    private function submitted(Station $station, User $sender, array $items): ItemDelivery
    {
        Sanctum::actingAs($sender);
        $id = $this->postJson('/api/item-deliveries', ['stationId' => $station->id, 'items' => $items])->assertCreated()->json('delivery.id');
        $this->postJson("/api/item-deliveries/{$id}/submit")->assertOk();

        return ItemDelivery::query()->findOrFail($id);
    }
}
