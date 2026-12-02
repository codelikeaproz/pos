<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\ItemDelivery;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeliveryRoleAccessApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_authenticates_with_station_and_inactive_production_is_denied(): void
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $production = User::factory()->production()->create([
            'email' => 'production@example.com',
            'password' => Hash::make('password'),
            'station_id' => $station->id,
        ]);

        $token = $this->postJson('/api/login', ['email' => $production->email, 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.role', UserRole::Production->value)
            ->assertJsonPath('user.station.id', $station->id)->json('token');
        $this->withToken($token)->getJson('/api/current-user')->assertOk()
            ->assertJsonPath('user.role', UserRole::Production->value)
            ->assertJsonPath('user.station.id', $station->id);

        $production->update(['is_active' => false]);
        $this->postJson('/api/login', ['email' => $production->email, 'password' => 'password'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Invalid credentials.');
    }

    public function test_production_without_station_is_denied_operational_access(): void
    {
        Sanctum::actingAs(User::factory()->production()->create(['station_id' => null]));
        $item = Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup', 'price' => '15.00']);

        $this->getJson('/api/item-delivery-options')->assertConflict();
        $this->getJson('/api/item-deliveries')->assertConflict();
        $this->postJson('/api/item-deliveries', [
            'stationId' => Station::query()->create(['name' => 'Target', 'location' => 'Campus'])->id,
            'items' => [['itemId' => $item->id, 'quantity' => '1.00']],
        ])->assertConflict();
    }

    public function test_production_operational_lookups_do_not_grant_master_data_management(): void
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        $item = Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup', 'price' => '15.00']);
        Sanctum::actingAs(User::factory()->production()->create(['station_id' => $station->id]));

        $this->getJson('/api/item-delivery-options')->assertOk()
            ->assertJsonPath('stations.0.id', $station->id)
            ->assertJsonPath('items.0.id', $item->id);
        $this->postJson('/api/stations', [])->assertForbidden();
        $this->postJson('/api/items', [])->assertForbidden();
        $this->postJson('/api/prices', [])->assertForbidden();
    }

    public function test_delivery_cannot_access_another_senders_draft_or_submitted_delivery(): void
    {
        [$station, $item, $sender, $otherSender] = $this->context();
        $foreignDraft = $this->draft($station, $item, $otherSender);
        Sanctum::actingAs($sender);
        $payload = ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => '2.00']]];

        $this->getJson("/api/item-deliveries/{$foreignDraft->id}")->assertNotFound();
        $this->putJson("/api/item-deliveries/{$foreignDraft->id}", $payload)->assertNotFound();
        $this->postJson("/api/item-deliveries/{$foreignDraft->id}/submit")->assertNotFound();

        Sanctum::actingAs($otherSender);
        $this->postJson("/api/item-deliveries/{$foreignDraft->id}/submit")->assertOk();
        Sanctum::actingAs($sender);
        $this->getJson("/api/item-deliveries/{$foreignDraft->id}")->assertNotFound();
        $this->putJson("/api/item-deliveries/{$foreignDraft->id}", $payload)->assertNotFound();
        $this->postJson("/api/item-deliveries/{$foreignDraft->id}/submit")->assertNotFound();
    }

    public function test_delivery_list_search_and_pagination_remain_sender_owned(): void
    {
        [$station, $item, $sender, $otherSender] = $this->context();
        $own = $this->draft($station, $item, $sender);
        $foreign = $this->draft($station, $item, $otherSender);
        Sanctum::actingAs($sender);

        $this->getJson('/api/item-deliveries?per_page=10')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own->id);
        $this->getJson('/api/item-deliveries?search='.$foreign->delivery_number)->assertOk()
            ->assertJsonPath('meta.total', 0)->assertJsonCount(0, 'data');
    }

    public function test_delivery_cannot_receive_or_post_inventory(): void
    {
        [$station, $item, $sender] = $this->context();
        $delivery = $this->draft($station, $item, $sender);
        Sanctum::actingAs($sender);
        $this->postJson("/api/item-deliveries/{$delivery->id}/submit")->assertOk();
        $line = $delivery->items()->firstOrFail();

        $this->postJson("/api/item-deliveries/{$delivery->id}/receive", [
            'items' => [['id' => $line->id, 'quantityReceived' => '1.00']],
        ])->assertForbidden();
        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertNull($delivery->fresh()->received_at);
    }

    public function test_production_is_denied_from_unrelated_modules(): void
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);
        Sanctum::actingAs(User::factory()->production()->create(['station_id' => $station->id]));

        foreach ([
            '/api/dashboard', '/api/accounting-dashboard', '/api/reports/sales', '/api/reports/cashiers',
            '/api/pos/items', '/api/orders', '/api/or-transactions', '/api/misc-orders', '/api/users',
            '/api/stations', '/api/items', '/api/customers', '/api/credit-monitoring', '/api/spoilages',
            '/api/prices', '/api/sale-remittances', '/api/station-items',
        ] as $path) {
            $this->getJson($path)->assertForbidden();
        }

        $this->postJson('/api/pos/checkout', [])->assertForbidden();
    }

    /** @return array{Station, Item, User, User} */
    private function context(): array
    {
        $station = Station::query()->create(['name' => 'Main', 'location' => 'Main']);

        return [
            $station,
            Item::query()->create(['item_code' => 'RCE', 'name' => 'Rice', 'units_backup' => 'cup', 'unit' => 'cup', 'price' => '15.00']),
            User::factory()->production()->create(['station_id' => $station->id]),
            User::factory()->production()->create(['station_id' => $station->id]),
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
}
