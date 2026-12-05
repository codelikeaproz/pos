<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Models\Station;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (in_array($user->role, [UserRole::Production, UserRole::Costing], true)) {
            abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');
        }
        $searchTerm = $request->string('search')->trim()->toString();
        $statusSort = $request->validate(['status_sort' => ['nullable', 'in:asc,desc']])['status_sort'] ?? null;

        $items = Item::query()->addSelect(['station_shortcut' => DB::table('station_item_shortcuts')->select('shortcut')
            ->whereColumn('item_id', 'items.id')->where('station_id', $user->role === UserRole::Costing ? $user->station_id : null)])
            ->when($user->role === UserRole::Production, fn ($query) => $query->availableForProduction($user))
            ->when($user->role === UserRole::Costing, fn ($query) => $query->where(fn ($scope) => $scope
                ->where('approval_status', Item::APPROVAL_APPROVED)
                ->orWhere('requested_by_station_id', $user->station_id)))
            ->when($searchTerm !== '', function ($query) use ($searchTerm) {
                $query->where(function ($searchQuery) use ($searchTerm) {
                    $searchQuery
                        ->where('item_code', 'like', "%{$searchTerm}%")
                        ->orWhere('name', 'like', "%{$searchTerm}%")
                        ->orWhere('units_backup', 'like', "%{$searchTerm}%");
                });
            })
            ->when($statusSort, fn ($query) => $query->orderBy('is_active', $statusSort === 'asc' ? 'desc' : 'asc'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($this->pageSize($request))
            ->withQueryString();

        $usedUnits = Item::query()
            ->when($user->role === UserRole::Production, fn ($query) => $query->availableForProduction($user))
            ->when($user->role === UserRole::Costing, fn ($query) => $query->where(fn ($scope) => $scope
                ->where('approval_status', Item::APPROVAL_APPROVED)
                ->orWhere('requested_by_station_id', $user->station_id)))
            ->where('units_backup', '!=', '')
            ->distinct()
            ->orderByRaw('lower(units_backup)')
            ->pluck('units_backup')
            ->values()
            ->all();

        return ItemResource::collection($items)->additional([
            'meta' => [
                'used_units' => $usedUnits,
            ],
        ])->response();
    }

    public function store(StoreItemRequest $request): JsonResponse
    {
        $user = $request->user();
        if ($user->role !== UserRole::Admin && ! $user->station_id) {
            abort(409, 'This account is not assigned to a Station.');
        }
        $initialPrice = $request->validated('initial_selling_price');
        $values = $request->validated();
        $stationId = $this->shortcutStation($request, $values);
        $item = DB::transaction(function () use ($request, $user, $initialPrice, $stationId, $values) {
            if ($stationId !== null) {
                Station::query()->whereKey($stationId)->lockForUpdate()->firstOrFail();
            }
            $fromProduction = $user->role === UserRole::Production;
            $item = Item::query()->create(array_merge($request->safe()->except(['initial_selling_price', 'pos_shortcut', 'shortcut_station_id']), [
                'is_active' => $fromProduction ? true : ($request->validated('is_active') ?? true),
                'approval_status' => Item::APPROVAL_APPROVED,
                'created_by_id' => $user->id,
                'requested_by_station_id' => $fromProduction ? $user->station_id : null,
                'approved_by_id' => $fromProduction ? null : $user->id,
                'approved_at' => $fromProduction ? null : now(),
            ]));
            $this->saveShortcut($item, $stationId, $values);
            if ($initialPrice !== null) {
                abort_unless($item->is_active, 409, 'Activate this Product before setting a Price.');
                $item->prices()->create(['station_id' => $user->station_id, 'amount' => $initialPrice, 'is_active' => true]);
            }

            return $item;
        });

        return response()->json([
            'message' => $initialPrice === null ? 'Item added successfully.' : 'Item and Station selling price saved.',
            'item' => (new ItemResource($item))->resolve(),
        ], 201);
    }

    public function show(Request $request, Item $item): JsonResponse
    {
        $this->authorizeItem($request, $item);
        $scope = $request->validate(['shortcut_station_id' => ['sometimes', 'required', 'integer', 'exists:stations,id']]);
        $stationId = $this->shortcutStation($request, $scope);
        $item->station_shortcut = $stationId === null ? null : DB::table('station_item_shortcuts')
            ->where('station_id', $stationId)->where('item_id', $item->id)->value('shortcut');

        return response()->json(['item' => (new ItemResource($item))->resolve()]);
    }

    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        $this->authorizeItem($request, $item, true);
        $values = $request->validated();
        $stationId = $this->shortcutStation($request, $values);
        $user = $request->user();
        if ($user->role !== UserRole::Admin) {
            unset($values['is_active']);
        }
        $item = DB::transaction(function () use ($item, $stationId, $values, $user) {
            if ($stationId !== null && array_key_exists('pos_shortcut', $values)) {
                Station::query()->whereKey($stationId)->lockForUpdate()->firstOrFail();
            }
            if ($user->role === UserRole::Production) {
                $item = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
                abort_unless($item->canEditInProduction($user), 403);
            }
            $item->update(collect($values)->except(['pos_shortcut', 'shortcut_station_id'])->all());
            $this->saveShortcut($item, $stationId, $values);

            return $item;
        });

        return response()->json([
            'message' => 'Item updated successfully.',
            'item' => (new ItemResource($item))->resolve(),
        ]);
    }

    public function approve(Request $request, Item $item): JsonResponse
    {
        $user = $request->user();
        if ($user->role === UserRole::Costing) {
            abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');
            abort_unless($item->requested_by_station_id === $user->station_id, 404);
        }
        $item = DB::transaction(function () use ($item, $user) {
            $locked = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->approval_status === Item::APPROVAL_PENDING, 409, 'Product is already approved.');
            $locked->update(['approval_status' => Item::APPROVAL_APPROVED, 'approved_by_id' => $user->id, 'approved_at' => now()]);

            return $locked;
        });

        return response()->json(['message' => 'Product approved.', 'item' => (new ItemResource($item))->resolve()]);
    }

    private function shortcutStation(Request $request, array $values): ?int
    {
        $user = $request->user();
        $requested = isset($values['shortcut_station_id']) ? (int) $values['shortcut_station_id'] : null;
        if ($user->role === UserRole::Admin) {
            if ($requested === null && isset($values['pos_shortcut'])) {
                throw ValidationException::withMessages(['pos_shortcut' => 'Select a Station for the POS shortcut.']);
            }

            return $requested;
        }
        if ($user->role === UserRole::Costing) {
            abort_unless($requested === null || $requested === (int) $user->station_id, 404);

            return (int) $user->station_id;
        }
        abort_if($requested !== null, 403);

        return null;
    }

    private function saveShortcut(Item $item, ?int $stationId, array $values): void
    {
        if ($stationId === null || ! array_key_exists('pos_shortcut', $values)) {
            return;
        }
        $shortcut = $values['pos_shortcut'];
        $mapping = ['station_id' => $stationId, 'item_id' => $item->id];
        if ($shortcut === null) {
            DB::table('station_item_shortcuts')->where($mapping)->delete();
        } else {
            $conflict = DB::table('station_item_shortcuts')->where('station_id', $stationId)
                ->where('shortcut', $shortcut)->where('item_id', '!=', $item->id)->lockForUpdate()->first();
            if ($conflict) {
                throw ValidationException::withMessages(['pos_shortcut' => 'This POS shortcut is already assigned to another item at this Station.']);
            }
            DB::table('station_item_shortcuts')->updateOrInsert($mapping, ['shortcut' => $shortcut]);
        }
        $item->station_shortcut = $shortcut;
    }

    private function authorizeItem(Request $request, Item $item, bool $editing = false): void
    {
        $user = $request->user();
        if ($user->role === UserRole::Production) {
            abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');
            abort_unless(Item::query()->availableForProduction($user)->whereKey($item->id)->exists(), 404);
            if ($editing) {
                abort_unless($item->canEditInProduction($user), 403);
            }
        } elseif ($user->role === UserRole::Costing) {
            abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');
            abort_unless($item->approval_status === Item::APPROVAL_APPROVED || $item->requested_by_station_id === $user->station_id, 404);
        }
    }
}
