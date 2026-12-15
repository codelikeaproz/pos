<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Price;
use App\Models\Spoilage;
use App\Models\SpoilageItem;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SpoilageApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_routes_are_admin_only_and_completed_records_cannot_be_edited_or_deleted(): void
    {
        [$station, $admin] = $this->setupStation();
        $spoilage = Spoilage::query()->create(['spoilage_number' => 'SPL20260930000001', 'station_id' => $station->id, 'recorded_by_id' => $admin->id, 'spoiled_at' => now()]);
        $this->getJson('/api/spoilages')->assertUnauthorized();
        $this->getJson('/api/spoilage-options')->assertUnauthorized();
        $this->postJson('/api/spoilages', [])->assertUnauthorized();
        Sanctum::actingAs(User::factory()->endUser()->create());
        $this->getJson('/api/spoilages')->assertForbidden();
        $this->getJson('/api/spoilage-options')->assertForbidden();
        $this->getJson('/api/spoilages/'.$spoilage->id)->assertForbidden();
        $this->postJson('/api/spoilages', [])->assertForbidden();
        Sanctum::actingAs($admin);
        $this->putJson('/api/spoilages/'.$spoilage->id, [])->assertStatus(405);
        $this->deleteJson('/api/spoilages/'.$spoilage->id)->assertStatus(405);
    }

    public function test_spoilage_deducts_exact_stock_and_records_negative_movements_for_multiple_items(): void
    {
        [$station, $admin] = $this->setupStation();
        [$beef, $beefStock] = $this->stock($station, 'BEEF', 'Beef', '20.00');
        [$milk, $milkStock] = $this->stock($station, 'MILK', 'Milk', '10.00');
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/spoilages', [
            'stationId' => $station->id, 'reason' => 'Power interruption', 'recordedById' => 999,
            'spoilageNumber' => 'FAKE', 'items' => [
                ['itemId' => $beef->id, 'quantity' => '2.50', 'itemName' => 'Fake'],
                ['itemId' => $milk->id, 'quantity' => '1.25'],
            ],
        ])->assertCreated()->assertJsonPath('spoilage.recordedBy.id', $admin->id);
        $id = $response->json('spoilage.id');
        $this->assertMatchesRegularExpression('/^SPL\d{14}$/', $response->json('spoilage.spoilageNumber'));
        $this->assertSame('17.50', $beefStock->fresh()->quantity);
        $this->assertSame('8.75', $milkStock->fresh()->quantity);
        $this->assertDatabaseCount('spoilage_items', 2);
        $this->assertSame(['-2.50', '-1.25'], InventoryMovement::query()->orderBy('item_id')->pluck('quantity_change')->all());
        $this->assertSame(2, InventoryMovement::query()->where('type', 'SPOILAGE')->count());
        $movement = InventoryMovement::query()->firstOrFail();
        $this->assertSame($beefStock->id, $movement->station_item_id);
        $this->assertSame($admin->id, $movement->actor_id);
        $this->assertSame('spoilage_item', $movement->reference_type);
        $this->assertSame(SpoilageItem::query()->firstOrFail()->id, $movement->reference_id);

        $record = Spoilage::query()->findOrFail($id);
        $this->assertSame($station->id, $record->station->id);
        $this->assertSame($admin->id, $record->recordedBy->id);
        $this->assertCount(2, $record->items);
        $this->assertSame($beef->id, $record->items->first()->item->id);
        $beef->update(['name' => 'Renamed Beef', 'item_code' => 'NEW-BEEF']);
        $this->getJson('/api/spoilages/'.$id)->assertOk()->assertJsonPath('spoilage.items.0.itemName', 'BEEF')->assertJsonPath('spoilage.items.0.itemCode', 'BEEF');
    }

    public function test_station_scoped_options_allow_inactive_items_with_stock_and_no_price(): void
    {
        [$station, $admin] = $this->setupStation();
        [$item, $balance] = $this->stock($station, 'OLD', 'Old Stock', '3.00');
        $item->update(['is_active' => false]);
        $otherStation = Station::query()->create(['name' => 'Other', 'location' => 'Other']);
        $this->stock($otherStation, 'OTHER', 'Other Stock', '4.00');
        $this->stock($station, 'ZERO', 'Zero Stock', '0.00');
        Sanctum::actingAs($admin);
        $this->getJson('/api/spoilage-options?station_id='.$station->id)->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $item->id)->assertJsonPath('items.0.available', '3.00');
        $this->getJson('/api/spoilage-options?station_id='.$station->id.'&item_search=OLD')->assertOk()->assertJsonCount(1, 'items');
        $this->postJson('/api/spoilages', ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => '1.00']]])->assertCreated();
        $this->assertSame('2.00', $balance->fresh()->quantity);
        $this->assertSame(0, Price::query()->count());
    }

    public function test_incident_date_can_be_backdated_but_not_set_in_the_future(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-01 04:00:00', 'UTC'));
        [$station, $admin] = $this->setupStation();
        [$item] = $this->stock($station, 'A', 'Apple', '5.00');
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/spoilages', [
            'stationId' => $station->id,
            'incidentDate' => '2026-09-25',
            'items' => [['itemId' => $item->id, 'quantity' => '1.00']],
        ])->assertCreated();

        $this->assertStringStartsWith('SPL20260925', $response->json('spoilage.spoilageNumber'));
        $this->assertSame('2026-09-25', Spoilage::query()->findOrFail($response->json('spoilage.id'))->spoiled_at->setTimezone('Asia/Manila')->toDateString());

        $this->postJson('/api/spoilages', [
            'stationId' => $station->id,
            'incidentDate' => '2026-10-02',
            'items' => [['itemId' => $item->id, 'quantity' => '1.00']],
        ])->assertUnprocessable()->assertJsonValidationErrors('incidentDate');
    }

    public function test_incident_period_uses_manila_midnight_and_preserves_manager_station_scope(): void
    {
        [$station, $admin] = $this->setupStation();
        $annex = Station::query()->create(['name' => 'Annex', 'location' => 'Annex']);
        $cases = [
            [$station, '2026-10-01 15:59:59'],
            [$station, '2026-10-01 16:00:00'],
            [$station, '2026-10-02 15:59:59'],
            [$station, '2026-10-02 16:00:00'],
            [$annex, '2026-10-02 02:00:00'],
        ];
        $numbers = [];
        foreach ($cases as $index => [$incidentStation, $timestamp]) {
            $number = 'SPL2026100200000'.($index + 1);
            $numbers[] = $number;
            Spoilage::query()->create([
                'spoilage_number' => $number,
                'station_id' => $incidentStation->id,
                'recorded_by_id' => $admin->id,
                'spoiled_at' => CarbonImmutable::parse($timestamp, 'UTC'),
            ]);
        }

        $path = '/api/spoilages?from_date=2026-10-02&to_date=2026-10-02';
        Sanctum::actingAs($admin);
        $this->getJson($path)->assertOk()->assertJsonPath('meta.total', 3);
        $this->getJson('/api/spoilages?to_date=2026-10-02')->assertOk()->assertJsonPath('meta.total', 4);
        $this->getJson('/api/spoilages?from_date=2026-10-03&to_date=2026-10-02')
            ->assertUnprocessable()->assertJsonValidationErrors('to_date');
        Sanctum::actingAs(User::factory()->manager()->create(['station_id' => $station->id]));
        $this->getJson($path.'&station_id='.$annex->id)->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.spoilageNumber', $numbers[2])
            ->assertJsonPath('data.1.spoilageNumber', $numbers[1]);
    }

    public function test_validation_and_stale_stock_reject_without_partial_writes(): void
    {
        [$station, $admin] = $this->setupStation();
        [$item, $stock] = $this->stock($station, 'A', 'Apple', '5.00');
        $unassigned = $this->item('B', 'Bread');
        Sanctum::actingAs($admin);
        $base = ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => '1.00']]];
        $this->postJson('/api/spoilages', array_merge($base, ['stationId' => 999]))->assertUnprocessable();
        $this->postJson('/api/spoilages', array_merge($base, ['items' => []]))->assertUnprocessable();
        $this->postJson('/api/spoilages', array_merge($base, ['items' => [['itemId' => 999, 'quantity' => '1']]]))->assertUnprocessable();
        $this->postJson('/api/spoilages', array_merge($base, ['items' => [['itemId' => $unassigned->id, 'quantity' => '1']]]))->assertUnprocessable();
        $this->postJson('/api/spoilages', array_merge($base, ['items' => [$base['items'][0], $base['items'][0]]]))->assertUnprocessable();
        foreach (['0', '-1', '1.125', '1.0001', '1000000000'] as $quantity) {
            $this->postJson('/api/spoilages', array_merge($base, ['items' => [['itemId' => $item->id, 'quantity' => $quantity]]]))->assertUnprocessable();
        }
        $this->postJson('/api/spoilages', array_merge($base, ['items' => [['itemId' => $item->id, 'quantity' => '6.00']]]))
            ->assertConflict()->assertJsonPath('currentStock.0.itemId', $item->id)->assertJsonPath('currentStock.0.available', '5.00');
        $stock->update(['quantity' => '2.00']);
        $this->postJson('/api/spoilages', array_merge($base, ['items' => [['itemId' => $item->id, 'quantity' => '3.00']]]))
            ->assertConflict()->assertJsonPath('currentStock.0.available', '2.00');
        $this->assertDatabaseCount('spoilages', 0);
        $this->assertDatabaseCount('spoilage_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertSame('2.00', $stock->fresh()->quantity);
    }

    public function test_second_item_movement_failure_rolls_back_all_spoilage_and_stock(): void
    {
        [$station, $admin] = $this->setupStation();
        [$first, $firstStock] = $this->stock($station, 'A', 'Apple', '10.00');
        [$second, $secondStock] = $this->stock($station, 'B', 'Bread', '20.00');
        Sanctum::actingAs($admin);
        $count = 0;
        Event::listen('eloquent.creating: '.InventoryMovement::class, function () use (&$count) {
            if (++$count === 2) {
                throw new \RuntimeException('Second movement failed');
            }
        });
        try {
            $this->withoutExceptionHandling()->postJson('/api/spoilages', [
                'stationId' => $station->id,
                'items' => [['itemId' => $first->id, 'quantity' => '2.00'], ['itemId' => $second->id, 'quantity' => '5.00']],
            ]);
            $this->fail('Expected failure');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Second movement failed', $exception->getMessage());
        } finally {
            Event::forget('eloquent.creating: '.InventoryMovement::class);
        }
        $this->assertDatabaseCount('spoilages', 0);
        $this->assertDatabaseCount('spoilage_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);
        $this->assertSame('10.00', $firstStock->fresh()->quantity);
        $this->assertSame('20.00', $secondStock->fresh()->quantity);
    }

    public function test_search_pagination_and_unique_number_constraint(): void
    {
        [$station, $admin] = $this->setupStation();
        [$item] = $this->stock($station, 'A', 'Apple', '20.00');
        Sanctum::actingAs($admin);
        for ($i = 0; $i < 11; $i++) {
            $this->postJson('/api/spoilages', ['stationId' => $station->id, 'reason' => 'Damage', 'items' => [['itemId' => $item->id, 'quantity' => '1.00']]])->assertCreated();
        }
        $this->getJson('/api/spoilages')->assertOk()->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11);
        $this->getJson('/api/spoilages?search=Damage')->assertOk()->assertJsonPath('meta.total', 11);
        $this->getJson('/api/spoilages?station_id='.$station->id)->assertOk()->assertJsonPath('meta.total', 11);
        $this->assertSame(11, Spoilage::query()->distinct()->count('spoilage_number'));
        $existing = Spoilage::query()->firstOrFail();
        try {
            Spoilage::query()->create(['spoilage_number' => $existing->spoilage_number, 'station_id' => $station->id, 'recorded_by_id' => $admin->id, 'spoiled_at' => now()]);
            $this->fail('Expected unique constraint');
        } catch (QueryException) {
            $this->assertDatabaseCount('spoilages', 11);
        }
    }

    public function test_sale_production_spoilage_and_adjustment_share_the_same_station_balance(): void
    {
        [$station, $admin] = $this->setupStation();
        [$item, $stock] = $this->stock($station, 'A', 'Apple', '10.00');
        $item->prices()->create(['station_id' => $station->id, 'amount' => '10.00', 'is_active' => true]);
        $cashier = User::factory()->endUser()->create(['station_id' => $station->id]);

        Sanctum::actingAs($cashier);
        $this->postJson('/api/pos/checkout', ['items' => [['itemId' => $item->id, 'quantity' => '3.00', 'expectedUnitPrice' => '10.00']], 'paymentMethod' => 'cash', 'cashReceived' => '30.00'])->assertCreated();
        $this->assertSame('7.00', $stock->fresh()->quantity);

        Sanctum::actingAs($admin);
        $this->postJson('/api/spoilages', ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => '8.00']]])
            ->assertConflict()->assertJsonPath('currentStock.0.available', '7.00');
        $this->confirmProduction($station, $item, '5.00');
        $this->assertSame('12.00', $stock->fresh()->quantity);
        $this->postJson('/api/spoilages', ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => '2.00']]])->assertCreated();
        $this->putJson('/api/station-items/'.$stock->id, ['quantity' => '11.00'])->assertOk();
        $this->assertSame('11.00', $stock->fresh()->quantity);
        $this->assertSame(['SALE', 'PRODUCTION', 'SPOILAGE', 'ADJUSTMENT'], InventoryMovement::query()->orderBy('id')->pluck('type')->all());
        $this->assertSame('10.00', $item->activePriceAmountForStation($station->id));
    }

    public function test_product_stock_is_independent_for_each_station_across_production_sale_and_spoilage(): void
    {
        $stationA = Station::query()->create(['name' => 'Station A', 'location' => 'A']);
        $stationB = Station::query()->create(['name' => 'Station B', 'location' => 'B']);
        $admin = User::factory()->admin()->create();
        $cashierA = User::factory()->endUser()->create(['station_id' => $stationA->id]);
        $cashierB = User::factory()->endUser()->create(['station_id' => $stationB->id]);
        $item = $this->item('BOUNDARY', 'Boundary Product');
        $item->prices()->create(['station_id' => $stationA->id, 'amount' => '10.00', 'is_active' => true]);
        $item->prices()->create(['station_id' => $stationB->id, 'amount' => '10.00', 'is_active' => true]);

        Sanctum::actingAs($admin);
        $this->confirmProduction($stationA, $item, '20.00');
        $this->confirmProduction($stationB, $item, '10.00');

        Sanctum::actingAs($cashierA);
        $this->postJson('/api/pos/checkout', ['items' => [['itemId' => $item->id, 'quantity' => '3.00', 'expectedUnitPrice' => '10.00']], 'paymentMethod' => 'cash', 'cashReceived' => '30.00'])->assertCreated();

        Sanctum::actingAs($admin);
        $this->postJson('/api/spoilages', ['stationId' => $stationB->id, 'items' => [['itemId' => $item->id, 'quantity' => '2.00']]])->assertCreated();

        $this->assertSame('17.00', StationItem::query()->where('station_id', $stationA->id)->where('item_id', $item->id)->firstOrFail()->quantity);
        $this->assertSame('8.00', StationItem::query()->where('station_id', $stationB->id)->where('item_id', $item->id)->firstOrFail()->quantity);
        $this->assertSame(['PRODUCTION', 'PRODUCTION', 'SALE', 'SPOILAGE'], InventoryMovement::query()->orderBy('id')->pluck('type')->all());
    }

    private function setupStation(): array
    {
        return [Station::query()->create(['name' => 'Main', 'location' => 'Main']), User::factory()->admin()->create()];
    }

    private function confirmProduction(Station $station, Item $item, string $quantity): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $production = $this->postJson('/api/productions', ['stationId' => $station->id, 'items' => [['itemId' => $item->id, 'quantity' => $quantity]]])->assertCreated()->json('production');
        $this->postJson("/api/productions/{$production['id']}/submit")->assertOk();
        $costing = User::factory()->costing()->create(['station_id' => $station->id]);
        Sanctum::actingAs($costing);
        $this->postJson("/api/productions/{$production['id']}/confirm", ['items' => [['id' => $production['items'][0]['id'], 'quantityConfirmed' => $quantity]]])->assertOk();
        Sanctum::actingAs(User::factory()->admin()->create());
    }

    private function item(string $code, string $name): Item
    {
        return Item::query()->create(['item_code' => $code, 'name' => $name, 'units_backup' => 'PIECE', 'unit' => '1', 'price' => '10.00']);
    }

    private function stock(Station $station, string $code, string $name, string $quantity): array
    {
        $item = $this->item($code, $name);

        return [$item, StationItem::query()->create(['station_id' => $station->id, 'item_id' => $item->id, 'quantity' => $quantity])];
    }
}
