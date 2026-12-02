<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemDelivery;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class DeliveryWorkflowApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_is_server_controlled_and_rejects_duplicate_or_invalid_lines(): void
    {
        [$station, $item, $sender] = $this->context();
        Sanctum::actingAs($sender);

        $delivery = $this->postJson('/api/item-deliveries', [
            'stationId' => $station->id,
            'status' => ItemDelivery::STATUS_RECEIVED,
            'items' => [['itemId' => $item->id, 'quantity' => '1.25']],
        ])->assertCreated()->assertJsonPath('delivery.status', ItemDelivery::STATUS_DRAFT)->json('delivery');
        $this->assertMatchesRegularExpression('/^DEL\d{14}$/', $delivery['deliveryNumber']);
        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);

        foreach (['0', '-1', '1.001', 'invalid'] as $quantity) {
            $this->postJson('/api/item-deliveries', [
                'stationId' => $station->id,
                'items' => [['itemId' => $item->id, 'quantity' => $quantity]],
            ])->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');
        }
        $this->postJson('/api/item-deliveries', [
            'stationId' => $station->id,
            'items' => [
                ['itemId' => $item->id, 'quantity' => '1.00'],
                ['itemId' => $item->id, 'quantity' => '2.00'],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('items.1.itemId');
    }

    public function test_sender_can_change_draft_station_items_and_quantities_without_posting_stock(): void
    {
        [$station, $item, $sender] = $this->context();
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $otherItem = Item::query()->create(['item_code' => 'CKE', 'name' => 'Coke', 'units_backup' => 'can', 'unit' => 'can', 'price' => '25.00']);
        $delivery = $this->draft($station, $item, $sender);
        Sanctum::actingAs($sender);

        $this->putJson("/api/item-deliveries/{$delivery->id}", [
            'stationId' => $otherStation->id,
            'senderNote' => 'Changed before submission',
            'items' => [['itemId' => $otherItem->id, 'quantity' => '3.50']],
        ])->assertOk()->assertJsonPath('delivery.station.id', $otherStation->id)
            ->assertJsonPath('delivery.items.0.itemId', $otherItem->id)
            ->assertJsonPath('delivery.items.0.quantitySent', '3.50');
        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_submission_revalidates_draft_and_freezes_sender_data(): void
    {
        [$station, $item, $sender, $manager] = $this->context();
        $delivery = $this->draft($station, $item, $sender);
        Sanctum::actingAs($sender);

        $this->postJson("/api/item-deliveries/{$delivery->id}/submit")
            ->assertOk()->assertJsonPath('delivery.status', ItemDelivery::STATUS_PENDING_RECEIPT);
        $this->postJson("/api/item-deliveries/{$delivery->id}/submit")->assertConflict();
        $this->assertDatabaseCount('operational_notifications', 1);
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $manager->id, 'related_entity_id' => $delivery->id]);

        $this->putJson("/api/item-deliveries/{$delivery->id}", [
            'stationId' => $station->id,
            'items' => [['itemId' => $item->id, 'quantity' => '9.00']],
        ])->assertConflict();
        $this->assertSame('1.00', $delivery->items()->firstOrFail()->fresh()->quantity_sent);
        $this->assertDatabaseCount('station_items', 0);
    }

    public function test_submission_rejects_empty_or_newly_invalid_draft(): void
    {
        [$station, $item, $sender] = $this->context();
        $empty = ItemDelivery::query()->create([
            'delivery_number' => 'DELEMPTY000001', 'status' => ItemDelivery::STATUS_DRAFT,
            'station_id' => $station->id, 'delivered_by_id' => $sender->id, 'delivered_at' => now(),
        ]);
        Sanctum::actingAs($sender);
        $this->postJson("/api/item-deliveries/{$empty->id}/submit")
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame(ItemDelivery::STATUS_DRAFT, $empty->fresh()->status);

        $delivery = $this->draft($station, $item, $sender);
        $item->update(['is_active' => false]);
        $this->postJson("/api/item-deliveries/{$delivery->id}/submit")
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame(ItemDelivery::STATUS_DRAFT, $delivery->fresh()->status);
    }

    public function test_receiving_validates_every_quantity_and_derives_final_status(): void
    {
        [$station, $item, $sender, $manager] = $this->context();
        $exact = $this->submitted($station, $item, $sender);
        Sanctum::actingAs($manager);
        $exactLine = $exact->items()->firstOrFail();
        $this->postJson("/api/item-deliveries/{$exact->id}/receive", [
            'items' => [['id' => $exactLine->id, 'quantityReceived' => '1.00']],
        ])->assertOk()->assertJsonPath('delivery.status', ItemDelivery::STATUS_RECEIVED);

        $variance = $this->submitted($station, $item, $sender);
        Sanctum::actingAs($manager);
        $line = $variance->items()->firstOrFail();
        foreach ([null, '-1', '1.001'] as $quantity) {
            $payload = ['id' => $line->id];
            if ($quantity !== null) {
                $payload['quantityReceived'] = $quantity;
            }
            $this->postJson("/api/item-deliveries/{$variance->id}/receive", ['items' => [$payload]])
                ->assertUnprocessable()->assertJsonValidationErrors('items.0.quantityReceived');
        }
        $this->postJson("/api/item-deliveries/{$variance->id}/receive", [
            'items' => [['id' => $line->id, 'quantityReceived' => '0.00', 'receiverNote' => 'None received']],
        ])->assertOk()->assertJsonPath('delivery.status', ItemDelivery::STATUS_RECEIVED_WITH_VARIANCE)
            ->assertJsonPath('delivery.items.0.quantityReceived', '0.00');
    }

    public function test_receiving_is_limited_to_target_manager_or_admin(): void
    {
        [$station, $item, $sender, $manager] = $this->context();
        $delivery = $this->submitted($station, $item, $sender);
        $line = $delivery->items()->firstOrFail();
        $payload = ['items' => [['id' => $line->id, 'quantityReceived' => '1.00']]];

        foreach ([User::factory()->endUser()->create(['station_id' => $station->id]), User::factory()->accounting()->create(), $sender] as $denied) {
            Sanctum::actingAs($denied);
            $this->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)->assertForbidden();
        }
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $otherStation->id]));
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)->assertNotFound();

        Sanctum::actingAs($manager);
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)->assertOk();

        $adminDelivery = $this->submitted($station, $item, $sender);
        $adminLine = $adminDelivery->items()->firstOrFail();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson("/api/item-deliveries/{$adminDelivery->id}/receive", [
            'items' => [['id' => $adminLine->id, 'quantityReceived' => '1.00']],
        ])->assertOk();
    }

    public function test_only_one_receiver_finalizes_and_receipt_failure_rolls_back_everything(): void
    {
        [$station, $item, $sender, $manager] = $this->context();
        $otherItem = Item::query()->create(['item_code' => 'CKE', 'name' => 'Coke', 'units_backup' => 'can', 'unit' => 'can', 'price' => '25.00']);
        Sanctum::actingAs($sender);
        $id = $this->postJson('/api/item-deliveries', [
            'stationId' => $station->id,
            'items' => [['itemId' => $item->id, 'quantity' => '1.00'], ['itemId' => $otherItem->id, 'quantity' => '2.00']],
        ])->assertCreated()->json('delivery.id');
        $this->postJson("/api/item-deliveries/{$id}/submit")->assertOk();
        $delivery = ItemDelivery::query()->findOrFail($id);
        $lines = $delivery->items()->orderBy('id')->get();
        $payload = ['items' => $lines->map(fn ($line) => ['id' => $line->id, 'quantityReceived' => $line->quantity_sent])->all()];

        $created = 0;
        InventoryMovement::creating(function () use (&$created) {
            if (++$created === 2) {
                throw new RuntimeException('Simulated movement failure.');
            }
        });
        Sanctum::actingAs($manager);
        try {
            $this->withoutExceptionHandling()->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload);
            $this->fail('Receipt should have failed.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated movement failure.', $exception->getMessage());
        }
        $this->assertSame(ItemDelivery::STATUS_PENDING_RECEIPT, $delivery->fresh()->status);
        $this->assertTrue($delivery->items()->whereNotNull('quantity_received')->doesntExist());
        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseMissing('operational_notifications', [
            'recipient_user_id' => $sender->id,
            'type' => 'DELIVERY_RECEIVED',
            'related_entity_id' => $delivery->id,
        ]);

        InventoryMovement::flushEventListeners();
        $this->withExceptionHandling()->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)->assertOk();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)->assertConflict();
        $this->assertDatabaseCount('inventory_movements', 2);
        $this->assertDatabaseCount('operational_notifications', 2);
    }

    /** @return array{Station, Item, User, User} */
    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);

        return [
            $station,
            Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup', 'price' => '15.00']),
            User::factory()->production()->create(['station_id' => $station->id]),
            User::factory()->manager()->create(['station_id' => $station->id]),
        ];
    }

    private function draft(Station $station, Item $item, User $sender): ItemDelivery
    {
        Sanctum::actingAs($sender);
        $id = $this->postJson('/api/item-deliveries', [
            'stationId' => $station->id,
            'items' => [['itemId' => $item->id, 'quantity' => '1.00']],
        ])->assertCreated()->json('delivery.id');

        return ItemDelivery::query()->findOrFail($id);
    }

    private function submitted(Station $station, Item $item, User $sender): ItemDelivery
    {
        $delivery = $this->draft($station, $item, $sender);
        $this->postJson("/api/item-deliveries/{$delivery->id}/submit")->assertOk();

        return $delivery->fresh();
    }
}
