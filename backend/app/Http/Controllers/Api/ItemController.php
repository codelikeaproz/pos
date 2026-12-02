<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (in_array($user->role, [UserRole::Production, UserRole::Costing], true)) {
            abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');
        }
        $searchTerm = $request->string('search')->trim()->toString();

        $items = Item::query()
            ->when($user->role === UserRole::Production, fn ($query) => $query->where('created_by_id', $user->id))
            ->when($user->role === UserRole::Costing, fn ($query) => $query->where(fn ($scope) => $scope
                ->where('approval_status', Item::APPROVAL_APPROVED)
                ->orWhere('requested_by_station_id', $user->station_id)))
            ->when($searchTerm !== '', function ($query) use ($searchTerm) {
                $query->where(function ($searchQuery) use ($searchTerm) {
                    $searchQuery
                        ->where('item_code', 'like', "%{$searchTerm}%")
                        ->orWhere('pos_shortcut', $searchTerm)
                        ->orWhere('name', 'like', "%{$searchTerm}%")
                        ->orWhere('units_backup', 'like', "%{$searchTerm}%");
                });
            })
            ->orderBy('name')
            ->paginate($this->pageSize($request))
            ->withQueryString();

        $usedUnits = Item::query()
            ->when($user->role === UserRole::Production, fn ($query) => $query->where('created_by_id', $user->id))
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
        $pending = $user->role === UserRole::Production;
        $item = Item::query()->create(array_merge($request->validated(), [
            'is_active' => $pending ? true : ($request->validated('is_active') ?? true),
            'approval_status' => $pending ? Item::APPROVAL_PENDING : Item::APPROVAL_APPROVED,
            'created_by_id' => $user->id,
            'requested_by_station_id' => $pending ? $user->station_id : null,
            'approved_by_id' => $pending ? null : $user->id,
            'approved_at' => $pending ? null : now(),
        ]));

        return response()->json([
            'message' => 'Item added successfully.',
            'item' => (new ItemResource($item))->resolve(),
        ], 201);
    }

    public function show(Request $request, Item $item): JsonResponse
    {
        $this->authorizeItem($request, $item);

        return response()->json(['item' => (new ItemResource($item))->resolve()]);
    }

    public function update(UpdateItemRequest $request, Item $item): JsonResponse
    {
        $this->authorizeItem($request, $item, true);
        $values = $request->validated();
        if ($request->user()->role !== UserRole::Admin) {
            unset($values['is_active']);
        }
        $item->update($values);

        return response()->json([
            'message' => 'Item updated successfully.',
            'item' => (new ItemResource($item->fresh()))->resolve(),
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

    private function authorizeItem(Request $request, Item $item, bool $editing = false): void
    {
        $user = $request->user();
        if ($user->role === UserRole::Production) {
            abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');
            abort_unless($item->created_by_id === $user->id, 404);
            if ($editing) {
                abort_unless($item->approval_status === Item::APPROVAL_PENDING, 403);
            }
        } elseif ($user->role === UserRole::Costing) {
            abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');
            abort_unless($item->approval_status === Item::APPROVAL_APPROVED || $item->requested_by_station_id === $user->station_id, 404);
        }
    }
}
