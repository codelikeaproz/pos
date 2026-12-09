<?php

namespace Tests\Feature;

use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ItemManagementApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_management_requires_authentication(): void
    {
        $this->getJson('/api/items')->assertUnauthorized();
    }

    public function test_end_user_cannot_access_item_management(): void
    {
        Sanctum::actingAs(User::factory()->endUser()->create());
        $this->getJson('/api/items')->assertForbidden();
        $this->postJson('/api/items', [])->assertForbidden();
    }

    public function test_admin_can_create_show_and_deactivate_a_product_without_global_price(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->postJson('/api/items', [
            'item_code' => 'FD-001',
            'name' => 'Cheeseburger',
            'units_backup' => 'SERVING',
            'unit' => '7',
        ])->assertCreated()
            ->assertJsonPath('message', 'Item added successfully.')
            ->assertJsonPath('item.item_code', 'FD-001')
            ->assertJsonPath('item.name', 'CHEESEBURGER')
            ->assertJsonPath('item.units_backup', 'SERVING')
            ->assertJsonPath('item.unit', '7')
            ->assertJsonMissingPath('item.reorder_point')
            ->assertJsonMissingPath('item.quantity')
            ->assertJsonPath('item.is_active', true)
            ->assertJsonMissingPath('item.price');

        $itemId = $response->json('item.id');
        $this->getJson("/api/items/{$itemId}")
            ->assertOk()->assertJsonPath('item.name', 'CHEESEBURGER');
        $this->putJson("/api/items/{$itemId}", [
            'item_code' => 'FD-001', 'name' => 'Cheeseburger',
            'units_backup' => 'SERVING', 'unit' => '7',
            'is_active' => false,
        ])->assertOk()->assertJsonPath('item.is_active', false)->assertJsonMissingPath('item.reorder_point');
        $this->assertDatabaseMissing('prices', ['item_id' => $itemId]);
    }

    public function test_item_code_name_and_unit_label_are_normalized_before_validation(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $input = ['item_code' => 'mixed-01', 'name' => 'Apple Cider 8oz', 'units_backup' => 'bottle', 'unit' => 'bottle'];
        $id = $this->postJson('/api/items', $input)->assertCreated()
            ->assertJsonPath('item.item_code', 'MIXED-01')
            ->assertJsonPath('item.name', 'APPLE CIDER 8OZ')
            ->assertJsonPath('item.units_backup', 'BOTTLE')->json('item.id');
        $this->postJson('/api/items', [...$input, 'item_code' => 'MiXeD-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('item_code');

        foreach (['mixed-01', 'apple', 'Apple', 'APPLE', 'apple cider', 'APPLE CIDER'] as $search) {
            $this->getJson('/api/items?search='.urlencode($search))->assertOk()->assertJsonPath('data.0.id', $id);
        }

        $updated = [...$input, 'item_code' => 'edited-01', 'name' => "Caf\u{00E9} (3-in-1) / 1.5L", 'units_backup' => 'pack'];
        $this->putJson("/api/items/{$id}", $updated)->assertOk()
            ->assertJsonPath('item.name', "CAF\u{00C9} (3-IN-1) / 1.5L")
            ->assertJsonPath('item.units_backup', 'PACK');
        $this->assertDatabaseHas('items', ['id' => $id, 'item_code' => 'EDITED-01', 'units_backup' => 'PACK', 'unit' => 'bottle']);

        $expanding = str_repeat("\u{00DF}", 128);
        $this->postJson('/api/items', [...$input, 'item_code' => 'too-long', 'name' => $expanding])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/items/{$id}", [...$input, 'name' => $expanding])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->putJson("/api/items/{$id}", [...$input, 'units_backup' => str_repeat("\u{00DF}", 26)])
            ->assertUnprocessable()->assertJsonValidationErrors('units_backup');
    }

    public function test_item_name_backfill_preflights_expansion_before_updating_any_record(): void
    {
        $valid = Item::query()->create($this->validItem(['item_code' => 'LEGACY-VALID']));
        $invalid = Item::query()->create($this->validItem(['item_code' => 'LEGACY-EXPANDS']));
        DB::table('items')->where('id', $valid->id)->update(['name' => 'mixed case']);
        DB::table('items')->where('id', $invalid->id)->update(['name' => str_repeat("\u{00DF}", 128)]);
        $this->artisan('items:normalize')
            ->expectsOutput("Item {$invalid->id} cannot be normalized within the existing name column.")
            ->assertFailed();

        $this->assertSame('mixed case', $valid->fresh()->name);
        $this->assertSame(str_repeat("\u{00DF}", 128), $invalid->fresh()->name);
    }

    public function test_legacy_normalize_names_command_changes_only_names(): void
    {
        $item = Item::query()->create($this->validItem());
        DB::table('items')->where('id', $item->id)->update(['item_code' => 'legacy-code', 'name' => 'mixed case']);

        $this->artisan('items:normalize-names')->expectsOutput('Item Names are uppercase.')->assertSuccessful();

        $this->assertSame('MIXED CASE', $item->fresh()->name);
        $this->assertSame('legacy-code', $item->fresh()->item_code);
    }

    public function test_item_code_backfill_rejects_collisions_without_updating_any_record(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('This fixture uses SQLite’s case-sensitive uniqueness to store the legacy collision.');
        }

        $first = Item::query()->create($this->validItem(['item_code' => 'LEGASSY-CODE']));
        $second = Item::query()->create($this->validItem(['item_code' => 'OTHER-CODE']));
        $legacyCode = "lega\u{00DF}y-code";
        DB::table('items')->where('id', $first->id)->update(['name' => 'mixed case']);
        DB::table('items')->where('id', $second->id)->update(['item_code' => $legacyCode]);

        $this->artisan('items:normalize')
            ->expectsOutput("Items {$first->id} and {$second->id} would share Item Code LEGASSY-CODE.")
            ->assertFailed();

        $this->assertSame('mixed case', $first->fresh()->name);
        $this->assertSame($legacyCode, $second->fresh()->item_code);
    }

    public function test_name_is_required(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/items', $this->validItem(['item_code' => 'DRINK-001', 'name' => 'Water']))
            ->assertCreated()->assertJsonPath('item.name', 'WATER')->assertJsonMissingPath('item.price');
        $this->postJson('/api/items', $this->validItem(['item_code' => 'DRINK-002', 'name' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    public function test_required_item_fields_are_validated(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson('/api/items', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['item_code', 'name', 'units_backup', 'unit']);
    }

    public function test_product_management_does_not_accept_reorder_point(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/items', $this->validItem(['reorder_point' => '5.00']))
            ->assertUnprocessable()->assertJsonValidationErrors('reorder_point');

        $item = Item::query()->create($this->validItem());
        $this->putJson("/api/items/{$item->id}", [...$this->validUpdate(), 'reorder_point' => '5.00'])
            ->assertUnprocessable()->assertJsonValidationErrors('reorder_point');
    }

    public function test_product_management_rejects_global_price_input(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/items', $this->validItem(['price' => '85.00']))
            ->assertUnprocessable()->assertJsonValidationErrors('price');
    }

    public function test_item_code_and_unit_validation_and_rejects_product_quantity(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/items', $this->validItem(['quantity' => '999999']))
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->postJson('/api/items', $this->validItem(['unit' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->postJson('/api/items', $this->validItem(['units_backup' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors('units_backup');
        $this->postJson('/api/items', $this->validItem(['item_code' => 'CUSTOM-UNIT', 'units_backup' => 'TRAY', 'unit' => '18']))
            ->assertCreated()->assertJsonPath('item.units_backup', 'TRAY')->assertJsonPath('item.unit', '18');

        $this->postJson('/api/items', $this->validItem())->assertCreated();
        $this->postJson('/api/items', $this->validItem(['name' => 'Duplicate code']))
            ->assertUnprocessable()->assertJsonValidationErrors('item_code');
    }

    public function test_admin_can_update_with_put_and_patch(): void
    {
        $item = Item::query()->create($this->validItem(['item_code' => 'EDIT-001', 'name' => 'Original']));
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->putJson("/api/items/{$item->id}", $this->validUpdate(['item_code' => 'EDIT-001', 'name' => 'Updated', 'units_backup' => 'KILOGRAM', 'unit' => '9']))
            ->assertOk()->assertJsonMissingPath('item.price');
        $this->patchJson("/api/items/{$item->id}", $this->validUpdate(['item_code' => 'EDIT-001', 'name' => 'Patched', 'units_backup' => 'BOX', 'unit' => '3']))
            ->assertOk()->assertJsonPath('item.name', 'PATCHED')->assertJsonMissingPath('item.price');
        $this->putJson("/api/items/{$item->id}", $this->validItem(['item_code' => 'EDIT-001', 'price' => '12.50']))
            ->assertUnprocessable()->assertJsonValidationErrors('price');
    }

    public function test_item_names_are_not_forced_to_be_unique(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $payload = $this->validItem(['item_code' => 'WATER-001', 'name' => 'Bottled Water']);
        $this->postJson('/api/items', $payload)->assertCreated();
        $this->postJson('/api/items', [...$payload, 'item_code' => 'WATER-002'])->assertCreated();
    }

    public function test_creating_and_updating_product_does_not_create_or_change_stock(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $response = $this->postJson('/api/items', $this->validItem())->assertCreated();
        $itemId = $response->json('item.id');
        $this->assertDatabaseCount('station_items', 0);
        $this->assertDatabaseCount('inventory_movements', 0);

        $this->putJson("/api/items/{$itemId}", $this->validUpdate(['name' => 'Updated Product']))->assertOk();
        $this->assertSame(0, StationItem::query()->where('item_id', $itemId)->count());
        $this->assertSame(0, InventoryMovement::query()->where('item_id', $itemId)->count());
    }

    public function test_searches_item_code_name_and_unit_name_and_returns_zero_results(): void
    {
        Item::query()->create($this->validItem(['item_code' => 'FD-SEARCH', 'name' => 'Cheeseburger', 'units_backup' => 'SERVING']));
        Sanctum::actingAs(User::factory()->admin()->create());

        foreach (['FD-SEARCH', 'Cheese', 'SERVING'] as $searchTerm) {
            $this->getJson('/api/items?search='.urlencode($searchTerm))->assertOk()->assertJsonCount(1, 'data');
        }
        $this->getJson('/api/items?search=missing')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 0);
    }

    public function test_empty_search_is_sorted_and_paginates_ten_records(): void
    {
        foreach (range(1, 11) as $number) {
            Item::query()->create($this->validItem(['item_code' => sprintf('ITM-%03d', $number), 'name' => sprintf('Item %02d', $number)]));
        }
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/items?search=&page=1')->assertOk()
            ->assertJsonCount(10, 'data')->assertJsonPath('data.0.name', 'ITEM 01')
            ->assertJsonPath('meta.per_page', 10)->assertJsonPath('meta.total', 11)->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/items?per_page=20')->assertOk()
            ->assertJsonCount(11, 'data')->assertJsonPath('meta.per_page', 20)->assertJsonPath('meta.last_page', 1);
        $this->getJson('/api/items?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_item_index_includes_distinct_used_units_for_suggestions(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/items', $this->validItem([
            'item_code' => 'UNIT-PCS',
            'name' => 'Piece Item',
            'units_backup' => 'pieces',
        ]))->assertCreated();
        $this->postJson('/api/items', $this->validItem([
            'item_code' => 'UNIT-TRAY',
            'name' => 'Tray Item',
            'units_backup' => 'TRAY',
        ]))->assertCreated();
        DB::table('items')->insert($this->validItem(['item_code' => 'LEGACY-TRAY', 'units_backup' => 'tray']));

        $this->getJson('/api/items?search=missing')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.used_units', ['PIECES', 'TRAY']);
    }

    /** @param array<string, mixed> $overrides */
    private function validItem(array $overrides = []): array
    {
        return array_merge([
            'item_code' => 'ITM-001',
            'name' => 'Test Item',
            'units_backup' => 'PIECE',
            'unit' => '1',
        ], $overrides);
    }

    private function validUpdate(array $overrides = []): array
    {
        return $this->validItem($overrides);
    }
}
