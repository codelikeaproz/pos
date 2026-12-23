<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Http\Resources\ItemResource;
use App\Models\Item;
use App\Models\Station;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function __construct(private readonly StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (in_array($user->role, [UserRole::Production, UserRole::Costing, UserRole::Manager], true)) {
            $this->stationAccess->stationId($user);
        }
        $searchTerm = $request->string('search')->trim()->toString();
        $statusSort = $request->validate(['status_sort' => ['nullable', 'in:asc,desc']])['status_sort'] ?? null;

        $shortcutStationId = in_array($user->role, [UserRole::Costing, UserRole::Manager], true) ? $user->station_id : null;
        $items = Item::query()->addSelect(['station_shortcut' => DB::table('station_item_shortcuts')->select('shortcut')
            ->whereColumn('item_id', 'items.id')->where('station_id', $shortcutStationId)])
            ->when($user->role === UserRole::Production, fn ($query) => $query->availableForProduction($user))
            ->when(in_array($user->role, [UserRole::Costing, UserRole::Manager], true), fn ($query) => $query->where(fn ($scope) => $scope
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
            ->when(in_array($user->role, [UserRole::Costing, UserRole::Manager], true), fn ($query) => $query->where(fn ($scope) => $scope
                ->where('approval_status', Item::APPROVAL_APPROVED)
                ->orWhere('requested_by_station_id', $user->station_id)))
            ->where('units_backup', '!=', '')
            ->distinct()
            ->orderByRaw('lower(units_backup)')
            ->pluck('units_backup')
            ->map(Item::uppercase(...))
            ->uniqueStrict()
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
            $this->stationAccess->recheckManager($user);
            if ($stationId !== null) {
                Station::query()->whereKey($stationId)->lockForUpdate()->firstOrFail();
            }
            $fromProduction = $user->role === UserRole::Production || $request->routeIs('production-product-requests.store');
            $autoApproved = $user->role === UserRole::Production;
            $item = $this->createItem(array_merge($request->safe()->except(['initial_selling_price', 'pos_shortcut', 'shortcut_station_id']), [
                'is_active' => $fromProduction ? true : ($request->validated('is_active') ?? true),
                'approval_status' => Item::APPROVAL_APPROVED,
                'created_by_id' => $user->id,
                'requested_by_station_id' => $fromProduction ? $user->station_id : null,
                'approved_by_id' => $autoApproved ? null : $user->id,
                'approved_at' => $autoApproved ? null : now(),
            ]));
            $this->saveShortcut($item, $stationId, $values);
            $this->auditProduct($item, AuditAction::Created, after: $this->productState($item),
                shortcutStation: $stationId, key: 'product:'.$item->id.':created');
            if ($initialPrice !== null) {
                abort_unless($item->is_active, 409, 'Activate this Product before setting a Price.');
                $price = $item->prices()->create(['station_id' => $user->station_id, 'amount' => $initialPrice, 'is_active' => true]);
                app(AuditLogService::class)->recordPrice($price, $item, null, AuditAction::Created);
            }

            return $item;
        });

        return response()->json([
            'message' => $initialPrice !== null ? 'Item and Station selling price saved.' : 'Item added successfully.',
            'item' => (new ItemResource($item))->resolve(),
        ], 201);
    }

    private function createItem(array $attributes): Item
    {
        try {
            return Item::query()->create($attributes);
        } catch (UniqueConstraintViolationException $exception) {
            $error = $exception->errorInfo ?? [];
            $message = $error[2] ?? '';
            $duplicateCode = match (DB::connection($exception->getConnectionName())->getDriverName()) {
                'mysql' => (int) ($error[1] ?? 0) === 1062
                    && preg_match("/ for key '(?:items\.)?items_item_code_unique'\z/D", $message) === 1,
                'sqlite' => in_array((int) ($error[1] ?? 0), [19, 2067], true)
                    && $message === 'UNIQUE constraint failed: items.item_code',
                default => false,
            };
            if (! $duplicateCode) {
                throw $exception;
            }

            throw ValidationException::withMessages(['item_code' => __('validation.unique', ['attribute' => 'item code'])]);
        }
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
        if (! in_array($user->role, [UserRole::Admin, UserRole::Manager], true)) {
            unset($values['is_active']);
        }
        $item = DB::transaction(function () use ($request, $item, $stationId, $values, $user) {
            $this->stationAccess->recheckManager($user);
            if ($stationId !== null && array_key_exists('pos_shortcut', $values)) {
                Station::query()->whereKey($stationId)->lockForUpdate()->firstOrFail();
            }
            $item = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($user->role === UserRole::Manager) {
                $this->authorizeItem($request, $item, true);
            }
            if ($user->role === UserRole::Production) {
                $item = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
                abort_unless($item->canEditInProduction($user), 403);
            }
            $before = $this->productState($item);
            $shortcutStation = array_key_exists('pos_shortcut', $values) ? $stationId : null;
            if ($shortcutStation !== null) {
                $before['shortcut'] = (string) DB::table('station_item_shortcuts')->where('station_id', $shortcutStation)->where('item_id', $item->id)->value('shortcut');
            }
            $item->update(collect($values)->except(['pos_shortcut', 'shortcut_station_id'])->all());
            $this->saveShortcut($item, $stationId, $values);
            $after = $this->productState($item);
            if ($shortcutStation !== null) {
                $after['shortcut'] = (string) $item->station_shortcut;
            }
            if ($before !== $after) {
                $action = $before['is_active'] === $after['is_active'] ? AuditAction::Updated
                    : ($after['is_active'] ? AuditAction::Activated : AuditAction::Deactivated);
                $this->auditProduct($item, $action, $before, $after, $shortcutStation);
            }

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
        if (in_array($user->role, [UserRole::Costing, UserRole::Manager], true)) {
            $this->stationAccess->stationId($user);
            abort_unless($item->requested_by_station_id === $user->station_id, 404);
        }
        $item = DB::transaction(function () use ($item, $user) {
            $this->stationAccess->recheckManager($user);
            $locked = Item::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            if ($user->role === UserRole::Manager) {
                abort_unless($locked->requested_by_station_id === $user->station_id, 404);
            }
            abort_unless($locked->approval_status === Item::APPROVAL_PENDING, 409, 'Product is already approved.');
            $before = $this->productState($locked);
            $locked->update(['approval_status' => Item::APPROVAL_APPROVED, 'approved_by_id' => $user->id, 'approved_at' => now()]);
            $this->auditProduct($locked, AuditAction::Approved, $before, $this->productState($locked), key: 'product:'.$locked->id.':approved');

            return $locked;
        });

        return response()->json(['message' => 'Product approved.', 'item' => (new ItemResource($item))->resolve()]);
    }

    private function productState(Item $item): array
    {
        return array_filter([
            'item_code' => $item->item_code, 'name' => $item->name, 'unit' => $item->units_backup,
            'is_active' => $item->is_active, 'approval' => $item->approval_status, 'reorder_point' => $item->reorder_point,
        ], fn ($value) => $value !== null);
    }

    private function auditProduct(Item $item, AuditAction $action, array $before = [], array $after = [], ?int $shortcutStation = null, ?string $key = null): void
    {
        app(AuditLogService::class)->record(AuditModule::ProductManagement, $action,
            $item->approval_status === Item::APPROVAL_PENDING && $item->requested_by_station_id ? Station::findOrFail($item->requested_by_station_id) : null,
            AuditEntity::Product, $item->id, oldValues: $before, newValues: $after,
            metadata: array_filter(['creator_id' => $item->created_by_id, 'origin_station_id' => $item->requested_by_station_id, 'shortcut_station_id' => $shortcutStation], fn ($value) => $value !== null),
            eventKey: $key);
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
        if (in_array($user->role, [UserRole::Costing, UserRole::Manager], true)) {
            $this->stationAccess->stationId($user);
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
            $needsTextStorage = str_contains($shortcut, '.') || strlen($shortcut) > 10
                || (strlen($shortcut) === 10 && strcmp($shortcut, '4294967295') > 0);
            if ($needsTextStorage && Schema::getColumnType('station_item_shortcuts', 'shortcut') !== 'varchar') {
                throw ValidationException::withMessages(['pos_shortcut' => 'Update the Station shortcut column to VARCHAR(32) before saving this code.']);
            }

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
            $this->stationAccess->stationId($user);
            abort_unless(Item::query()->availableForProduction($user)->whereKey($item->id)->exists(), 404);
            if ($editing) {
                abort_unless($item->canEditInProduction($user), 403);
            }
        } elseif (in_array($user->role, [UserRole::Costing, UserRole::Manager], true)) {
            $this->stationAccess->stationId($user);
            abort_unless($item->approval_status === Item::APPROVAL_APPROVED || $item->requested_by_station_id === $user->station_id, 404);
        }
    }
}
