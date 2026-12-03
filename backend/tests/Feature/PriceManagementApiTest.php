<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\OrderItem;
use App\Models\Price;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PriceManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_independent_station_price_history(): void
    {
        [$first, $second] = $this->stations();
        $item = $this->item();
        $firstPrice = $this->price($first, $item, '150.00');
        $secondPrice = $this->price($second, $item, '210.00');
        Sanctum::actingAs(User::factory()->admin()->create());

        $new = $this->postJson('/api/prices', ['station_id' => $first->id, 'item_id' => $item->id, 'amount' => '160.00'])
            ->assertCreated()->assertJsonPath('price.station.id', $first->id)->json('price.id');
        $this->assertFalse($firstPrice->fresh()->is_active);
        $this->assertTrue($secondPrice->fresh()->is_active);

        $this->postJson("/api/prices/{$firstPrice->id}/activate")->assertOk();
        $this->assertTrue($firstPrice->fresh()->is_active);
        $this->assertFalse(Price::query()->findOrFail($new)->is_active);
        $this->assertTrue($secondPrice->fresh()->is_active);
    }

    public function test_costing_is_limited_to_own_station_and_manipulated_station_is_ignored(): void
    {
        [$first, $second] = $this->stations();
        $item = $this->item();
        $firstPrice = $this->price($first, $item, '150.00', false);
        $secondPrice = $this->price($second, $item, '210.00');
        $costing = User::factory()->costing()->create(['station_id' => $first->id]);
        Sanctum::actingAs($costing);

        $this->getJson('/api/prices')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.station.id', $first->id);
        $this->getJson('/api/prices?station_id='.$second->id)->assertOk()->assertJsonPath('meta.total', 1);
        $this->postJson('/api/prices', ['station_id' => $second->id, 'item_id' => $item->id, 'amount' => '155.00'])
            ->assertCreated()->assertJsonPath('price.station.id', $first->id);
        $this->postJson("/api/prices/{$secondPrice->id}/activate")->assertNotFound();
        $this->postJson("/api/prices/{$firstPrice->id}/activate")->assertOk();
        $this->assertSame(1, Price::query()->where('station_id', $second->id)->count());
    }

    public function test_other_roles_are_denied_price_management(): void
    {
        foreach (['manager', 'endUser', 'accounting', 'production'] as $state) {
            Sanctum::actingAs(User::factory()->{$state}()->create());
            $this->getJson('/api/prices')->assertForbidden();
            $this->postJson('/api/prices', [])->assertForbidden();
        }
    }

    public function test_price_options_show_station_active_price_and_duplicate_amount_is_rejected(): void
    {
        [$first, $second] = $this->stations();
        $item = $this->item();
        $this->price($first, $item, '20.00');
        $this->price($first, $item, '30.00', false);
        $this->price($second, $item, '25.00');

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/price-item-options?station_id='.$second->id)
            ->assertOk()->assertJsonPath('items.0.current_price', '25.00');
        Sanctum::actingAs(User::factory()->costing()->create(['station_id' => $first->id]));
        $this->getJson('/api/price-item-options?station_id='.$second->id)
            ->assertOk()->assertJsonPath('items.0.current_price', '20.00')
            ->assertJsonPath('items.0.price_conflict', false);

        $this->postJson('/api/prices', ['item_id' => $item->id, 'amount' => '20'])
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->assertDatabaseCount('prices', 3);
    }

    public function test_pos_and_checkout_resolve_only_the_authenticated_station_price(): void
    {
        [$first, $second] = $this->stations();
        $item = $this->item();
        $this->price($first, $item, '150.00');
        $this->price($second, $item, '210.00');
        StationItem::query()->create(['station_id' => $first->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        StationItem::query()->create(['station_id' => $second->id, 'item_id' => $item->id, 'quantity' => '5.00']);

        $firstCashier = User::factory()->endUser()->create(['station_id' => $first->id]);
        Sanctum::actingAs($firstCashier);
        $this->getJson('/api/pos/items')->assertOk()->assertJsonPath('data.0.price', '150.00');

        $secondCashier = User::factory()->endUser()->create(['station_id' => $second->id]);
        Sanctum::actingAs($secondCashier);
        $this->getJson('/api/pos/items')->assertOk()->assertJsonPath('data.0.price', '210.00');
        $this->postJson('/api/pos/checkout', $this->checkout($item->id, '210.00'))->assertCreated();
        $this->assertSame('210.00', OrderItem::query()->firstOrFail()->unit_price);
    }

    public function test_missing_own_station_price_never_falls_back_to_another_station(): void
    {
        [$first, $second] = $this->stations();
        $item = $this->item();
        $this->price($second, $item, '210.00');
        StationItem::query()->create(['station_id' => $first->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        Sanctum::actingAs(User::factory()->endUser()->create(['station_id' => $first->id]));

        $this->getJson('/api/pos/items')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/pos/checkout', $this->checkout($item->id, '210.00'))->assertUnprocessable();
    }

    public function test_other_station_price_change_does_not_stale_current_station_cart(): void
    {
        [$first, $second] = $this->stations();
        $item = $this->item();
        $this->price($first, $item, '150.00');
        $this->price($second, $item, '210.00');
        StationItem::query()->create(['station_id' => $first->id, 'item_id' => $item->id, 'quantity' => '5.00']);
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson('/api/prices', ['station_id' => $second->id, 'item_id' => $item->id, 'amount' => '220.00'])->assertCreated();
        Sanctum::actingAs(User::factory()->endUser()->create(['station_id' => $first->id]));

        $this->postJson('/api/pos/checkout', $this->checkout($item->id, '150.00'))->assertCreated();
    }

    /** @return array{Station, Station} */
    private function stations(): array
    {
        return [
            Station::query()->create(['name' => 'Main', 'location' => 'Main']),
            Station::query()->create(['name' => 'Second', 'location' => 'Second']),
        ];
    }

    private function item(): Item
    {
        return Item::query()->create(['item_code' => 'TIL', 'name' => 'Tilapia', 'units_backup' => 'kg', 'unit' => 'kg']);
    }

    private function price(Station $station, Item $item, string $amount, bool $active = true): Price
    {
        return Price::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'amount' => $amount, 'is_active' => $active]);
    }

    private function checkout(int $itemId, string $expectedPrice): array
    {
        return ['items' => [['itemId' => $itemId, 'quantity' => '1.00', 'expectedUnitPrice' => $expectedPrice]], 'paymentMethod' => 'cash', 'cashReceived' => '500.00'];
    }
}
