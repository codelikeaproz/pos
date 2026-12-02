<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemDelivery;
use App\Models\OperationalNotification;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemDeliveryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_and_submission_do_not_change_inventory(): void
    {
        [$station, $sender, $manager, $item] = $this->context();
        Sanctum::actingAs($sender);
        $delivery = $this->postJson('/api/item-deliveries', ['stationId' => $station->id, 'senderNote' => 'For receiving', 'items' => [['itemId' => $item->id, 'quantity' => '5.00']]])
            ->assertCreated()->assertJsonPath('delivery.status', 'DRAFT')->json('delivery');
        $this->assertDatabaseCount('station_items', 0);
        $this->postJson("/api/item-deliveries/{$delivery['id']}/submit")->assertOk()->assertJsonPath('delivery.status', 'PENDING_RECEIPT');
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $manager->id, 'type' => 'DELIVERY_SUBMITTED']);
    }

    public function test_sender_can_edit_only_a_draft(): void
    {
        [$station, $sender, , $item] = $this->context();
        Sanctum::actingAs($sender);
        $delivery = $this->postJson('/api/item-deliveries', ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => '1.00']]])->assertCreated()->json('delivery');
        $this->putJson("/api/item-deliveries/{$delivery['id']}", ['stationId' => $station->id, 'senderNote' => 'Updated', 'items' => [['itemId' => $item->id, 'quantity' => '3.00']]])
            ->assertOk()->assertJsonPath('delivery.senderNote', 'Updated')->assertJsonPath('delivery.items.0.quantitySent', '3.00');
        $this->postJson("/api/item-deliveries/{$delivery['id']}/submit")->assertOk();
        $this->putJson("/api/item-deliveries/{$delivery['id']}", ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => '4.00']]])->assertStatus(409);
    }

    public function test_manager_receives_actual_quantity_and_inventory_posts_once(): void
    {
        [$station, $sender, $manager, $item] = $this->context();
        $delivery = $this->submittedDelivery($station, $sender, $item, '5.00');
        $line = $delivery->items()->firstOrFail();
        Sanctum::actingAs($manager);
        $payload = ['receiverNote' => 'Counted', 'items' => [['id' => $line->id, 'quantityReceived' => '4.00', 'receiverNote' => 'One short']]];
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)
            ->assertOk()->assertJsonPath('delivery.status', 'RECEIVED_WITH_VARIANCE')->assertJsonPath('delivery.items.0.quantityReceived', '4.00');
        $this->assertDatabaseHas('station_items', ['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => '4.00']);
        $this->assertDatabaseHas('inventory_movements', ['item_id' => $item->id, 'quantity_change' => '4.00', 'actor_id' => $manager->id]);
        $this->assertDatabaseHas('operational_notifications', ['recipient_user_id' => $sender->id, 'type' => 'DELIVERY_RECEIVED']);
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)->assertStatus(409);
        $this->assertSame('4.00', StationItem::query()->firstOrFail()->quantity);
        $this->assertDatabaseCount('inventory_movements', 1);
    }

    public function test_variance_requires_note_and_other_station_manager_is_rejected(): void
    {
        [$station, $sender, $manager, $item] = $this->context();
        $delivery = $this->submittedDelivery($station, $sender, $item, '5.00');
        $line = $delivery->items()->firstOrFail();
        Sanctum::actingAs($manager);
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", ['items' => [['id' => $line->id, 'quantityReceived' => '4.00']]])
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertDatabaseCount('station_items', 0);
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $otherStation->id]));
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", ['items' => [['id' => $line->id, 'quantityReceived' => '5.00']]])->assertNotFound();
    }

    public function test_delivery_and_manager_history_are_scoped(): void
    {
        [$station, $sender, $manager, $item] = $this->context();
        $own = $this->submittedDelivery($station, $sender, $item, '1.00');
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $otherSender = User::factory()->production()->create(['station_id' => $otherStation->id]);
        $other = $this->submittedDelivery($otherStation, $otherSender, $item, '1.00');
        Sanctum::actingAs($sender);
        $this->getJson('/api/item-deliveries')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own->id);
        $this->getJson("/api/item-deliveries/{$other->id}")->assertNotFound();
        Sanctum::actingAs($manager);
        $this->getJson('/api/item-deliveries')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own->id);
        $this->getJson("/api/item-deliveries/{$other->id}")->assertNotFound();
    }

    public function test_notifications_are_recipient_scoped_and_can_be_read(): void
    {
        [, $sender, $manager] = $this->context();
        $notification = OperationalNotification::query()->create(['recipient_user_id' => $manager->id, 'type' => 'DELIVERY_SUBMITTED', 'title' => 'Delivery', 'message' => 'Ready']);
        Sanctum::actingAs($manager);
        $this->getJson('/api/notifications')->assertOk()->assertJsonPath('unread', 1);
        $this->patchJson("/api/notifications/{$notification->id}/read")->assertOk();
        $this->assertNotNull($notification->fresh()->read_at);
        Sanctum::actingAs($sender);
        $this->patchJson("/api/notifications/{$notification->id}/read")->assertNotFound();
    }

    private function submittedDelivery(Station $station, User $sender, Item $item, string $quantity): ItemDelivery
    {
        Sanctum::actingAs($sender);
        $id = $this->postJson('/api/item-deliveries', ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => $quantity]]])->assertCreated()->json('delivery.id');
        $this->postJson("/api/item-deliveries/{$id}/submit")->assertOk();

        return ItemDelivery::query()->findOrFail($id);
    }

    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $sender = User::factory()->production()->create(['station_id' => $station->id]);
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $item = Item::query()->create(['item_code' => 'A', 'name' => 'Apple', 'units_backup' => 'PIECE', 'unit' => '1', 'price' => '10.00']);

        return [$station, $sender, $manager, $item];
    }
}
