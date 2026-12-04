<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Price;
use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ManagementStatusSortApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_and_inactive_sorting_runs_before_pagination(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);
        $station = Station::query()->create(['name' => 'Main Gate', 'location' => 'CMU']);
        $activeItem = Item::query()->create(['item_code' => 'ACTIVE', 'name' => 'Z Active', 'units_backup' => 'PCS', 'unit' => 'PCS']);
        $activePrice = Price::query()->create(['station_id' => $station->id, 'item_id' => $activeItem->id, 'amount' => '20.00', 'is_active' => true]);

        for ($index = 1; $index <= 10; $index++) {
            User::factory()->endUser()->create(['name' => "A User {$index}", 'station_id' => $station->id, 'is_active' => false]);
            Item::query()->create(['item_code' => "INACTIVE-{$index}", 'name' => "A Item {$index}", 'units_backup' => 'PCS', 'unit' => 'PCS', 'is_active' => false]);
            Price::query()->create(['station_id' => $station->id, 'item_id' => $activeItem->id, 'amount' => $index, 'is_active' => false]);
        }

        foreach (['items' => $activeItem->id, 'prices' => $activePrice->id, 'users' => $admin->id] as $resource => $activeId) {
            $this->getJson("/api/{$resource}?status_sort=asc")->assertOk()->assertJsonPath('data.0.id', $activeId);
            $this->getJson("/api/{$resource}?status_sort=desc&page=2")->assertOk()->assertJsonPath('data.0.id', $activeId);
            $this->getJson("/api/{$resource}?status_sort=invalid")->assertUnprocessable()->assertJsonValidationErrors('status_sort');
        }
    }
}
