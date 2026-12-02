<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemDelivery;
use App\Models\OperationalNotification;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveryNotificationsHistoryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_notifies_only_active_target_station_managers_once(): void
    {
        [$station, $item, $sender] = $this->context();
        $activeManagers = User::factory()->count(2)->manager()->create(['station_id' => $station->id]);
        $inactiveManager = User::factory()->manager()->create(['station_id' => $station->id, 'is_active' => false]);
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $foreignManager = User::factory()->manager()->create(['station_id' => $otherStation->id]);
        $delivery = $this->draft($station, $item, $sender);

        Sanctum::actingAs($sender);
        $this->postJson("/api/item-deliveries/{$delivery->id}/submit")->assertOk();
        $this->postJson("/api/item-deliveries/{$delivery->id}/submit")->assertStatus(409);

        $this->assertDatabaseCount('operational_notifications', 2);
        foreach ($activeManagers as $manager) {
            $this->assertDatabaseHas('operational_notifications', [
                'recipient_user_id' => $manager->id,
                'type' => 'DELIVERY_SUBMITTED',
                'related_entity_id' => $delivery->id,
            ]);
        }
        $this->assertDatabaseMissing('operational_notifications', ['recipient_user_id' => $inactiveManager->id]);
        $this->assertDatabaseMissing('operational_notifications', ['recipient_user_id' => $foreignManager->id]);
        $this->assertDatabaseMissing('operational_notifications', ['recipient_user_id' => $sender->id]);

        Sanctum::actingAs($activeManagers->first());
        $this->getJson('/api/notifications')->assertOk()
            ->assertJsonPath('data.0.delivery_status', ItemDelivery::STATUS_PENDING_RECEIPT);
    }

    public function test_submission_without_an_active_manager_still_succeeds(): void
    {
        [$station, $item, $sender] = $this->context();
        User::factory()->manager()->create(['station_id' => $station->id, 'is_active' => false]);
        $delivery = $this->draft($station, $item, $sender);

        Sanctum::actingAs($sender);
        $this->postJson("/api/item-deliveries/{$delivery->id}/submit")
            ->assertOk()->assertJsonPath('delivery.status', ItemDelivery::STATUS_PENDING_RECEIPT);
        $this->assertDatabaseCount('operational_notifications', 0);
    }

    public function test_successful_receipt_notifies_only_original_sender_and_failed_repeat_does_not_duplicate(): void
    {
        [$station, $item, $sender] = $this->context();
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $otherSender = User::factory()->production()->create(['station_id' => $station->id]);
        $delivery = $this->submitted($station, $item, $sender);
        $line = $delivery->items()->firstOrFail();
        OperationalNotification::query()->where('type', 'DELIVERY_SUBMITTED')->delete();
        $payload = ['receiverNote' => 'Counted', 'items' => [[
            'id' => $line->id, 'quantityReceived' => '0.00', 'receiverNote' => 'Nothing arrived',
        ]]];

        Sanctum::actingAs($manager);
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)
            ->assertOk()->assertJsonPath('delivery.status', ItemDelivery::STATUS_RECEIVED_WITH_VARIANCE);
        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", $payload)->assertStatus(409);

        $this->assertDatabaseCount('operational_notifications', 1);
        $this->assertDatabaseHas('operational_notifications', [
            'recipient_user_id' => $sender->id,
            'type' => 'DELIVERY_RECEIVED',
            'related_entity_id' => $delivery->id,
        ]);
        $this->assertDatabaseMissing('operational_notifications', ['recipient_user_id' => $otherSender->id]);
    }

    public function test_notification_listing_count_and_mark_read_are_recipient_owned_and_idempotent(): void
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $managerA = User::factory()->manager()->create(['station_id' => $station->id]);
        $managerB = User::factory()->manager()->create(['station_id' => $station->id]);
        $noticeA = OperationalNotification::query()->create(['recipient_user_id' => $managerA->id, 'type' => 'DELIVERY_SUBMITTED', 'title' => 'A', 'message' => 'A']);
        $noticeB = OperationalNotification::query()->create(['recipient_user_id' => $managerB->id, 'type' => 'DELIVERY_SUBMITTED', 'title' => 'B', 'message' => 'B']);

        Sanctum::actingAs($managerA);
        $this->getJson('/api/notifications')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('unread', 1)
            ->assertJsonPath('data.0.id', $noticeA->id)
            ->assertJsonPath('data.0.delivery_status', null);
        $this->patchJson("/api/notifications/{$noticeB->id}/read")->assertNotFound();
        $this->assertNull($noticeB->fresh()->read_at);
        $this->patchJson("/api/notifications/{$noticeA->id}/read")->assertOk();
        $readAt = $noticeA->fresh()->read_at?->toISOString();
        $this->patchJson("/api/notifications/{$noticeA->id}/read")->assertOk();
        $this->assertSame($readAt, $noticeA->fresh()->read_at?->toISOString());

        Sanctum::actingAs($managerB);
        $this->getJson('/api/notifications')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('unread', 1)
            ->assertJsonPath('data.0.id', $noticeB->id);
    }

    public function test_history_scope_is_applied_before_search_filters_and_pagination(): void
    {
        [$station, $item, $sender] = $this->context();
        $manager = User::factory()->manager()->create(['station_id' => $station->id]);
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $otherSender = User::factory()->production()->create(['station_id' => $otherStation->id]);
        $ownDraft = $this->draft($station, $item, $sender);
        $ownSubmitted = $this->submitted($station, $item, $sender);
        $foreignSubmitted = $this->submitted($otherStation, $item, $otherSender);

        Sanctum::actingAs($sender);
        $this->getJson('/api/item-deliveries?per_page=10')->assertOk()
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/item-deliveries?search='.$foreignSubmitted->delivery_number)->assertOk()
            ->assertJsonPath('meta.total', 0);

        Sanctum::actingAs($manager);
        $this->getJson('/api/item-deliveries?station_id='.$otherStation->id.'&per_page=10')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $ownSubmitted->id);
        $this->getJson('/api/item-deliveries?search='.$foreignSubmitted->delivery_number)->assertOk()
            ->assertJsonPath('meta.total', 0);
        $this->getJson("/api/item-deliveries/{$ownDraft->id}")->assertNotFound();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/item-deliveries?status='.ItemDelivery::STATUS_PENDING_RECEIPT)
            ->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/item-deliveries?station_id='.$otherStation->id)
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $foreignSubmitted->id);

        Sanctum::actingAs(User::factory()->endUser()->create(['station_id' => $station->id]));
        $this->getJson('/api/item-deliveries')->assertForbidden();
        Sanctum::actingAs(User::factory()->accounting()->create());
        $this->getJson('/api/item-deliveries')->assertForbidden();
    }

    /** @return array{Station, Item, User} */
    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);

        return [
            $station,
            Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup', 'price' => '15.00']),
            User::factory()->production()->create(['station_id' => $station->id]),
        ];
    }

    private function draft(Station $station, Item $item, User $sender): ItemDelivery
    {
        Sanctum::actingAs($sender);
        $id = $this->postJson('/api/item-deliveries', [
            'stationId' => $station->id,
            'items' => [['itemId' => $item->id, 'quantity' => '2.00']],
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
