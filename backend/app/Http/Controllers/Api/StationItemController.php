<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStationItemRequest;
use App\Http\Requests\UpdateStationItemRequest;
use App\Http\Resources\StationItemResource;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Station;
use App\Models\StationItem;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StationItemController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate(['station_id' => ['nullable', 'integer', 'exists:stations,id']]);
        $stationId = $this->stationAccess->stationId($request->user(), isset($validated['station_id']) ? (int) $validated['station_id'] : null);
        $searchTerm = $request->string('search')->trim()->toString();
        $stationItems = StationItem::query()->with(['station', 'item'])->withExists('movements')
            ->when($stationId, fn ($query) => $query->where('station_id', $stationId))
            ->when($searchTerm !== '', fn ($query) => $query->whereHas('item', fn ($itemQuery) => $itemQuery
                ->where('name', 'like', "%{$searchTerm}%")
                ->orWhere('item_code', 'like', "%{$searchTerm}%")
                ->orWhere('units_backup', 'like', "%{$searchTerm}%")
                ->orWhere('unit', 'like', "%{$searchTerm}%")))
            ->join('items', 'items.id', '=', 'station_items.item_id')
            ->select('station_items.*')->withMovementSummary()->orderBy('items.name')->paginate($this->pageSize($request))->withQueryString();

        return StationItemResource::collection($stationItems)->response();
    }

    public function refundRestocks(Request $request, StationItem $stationItem): JsonResponse
    {
        $this->stationAccess->authorize($request->user(), $stationItem->station_id);
        $stationItem->load(['station:id,name', 'item:id,name']);
        $movements = $stationItem->movements()->where('inventory_movements.type', 'REFUND_RESTOCK')
            ->where('inventory_movements.reference_type', 'refund_item')
            ->join('refund_items', 'refund_items.id', '=', 'inventory_movements.reference_id')
            ->join('refunds', 'refunds.id', '=', 'refund_items.refund_id')
            ->where('refunds.station_id', $stationItem->station_id)
            ->select('inventory_movements.*', 'refunds.refund_number', 'refund_items.item_name_snapshot')
            ->with('actor:id,name')->latest('inventory_movements.created_at')->orderByDesc('inventory_movements.id')
            ->paginate($this->pageSize($request))
            ->through(fn (InventoryMovement $movement) => [
                'id' => $movement->id,
                'station' => $stationItem->station->name,
                'product' => $movement->item_name_snapshot,
                'quantity' => $movement->quantity_change,
                'actor' => $movement->actor?->name,
                'createdAt' => $movement->created_at->toISOString(),
                'refundNumber' => $movement->refund_number,
            ]);

        return response()->json($movements);
    }

    public function options(Request $request): JsonResponse
    {
        $stationId = $this->stationAccess->stationId($request->user());
        $searchTerm = $request->string('item_search')->trim()->toString();

        return response()->json([
            'stations' => $request->user()->role === UserRole::Manager ? Station::query()->whereKey($stationId)->get(['id', 'name']) : Station::query()->orderBy('name')->get(['id', 'name']),
            'items' => Item::query()
                ->when($searchTerm !== '', fn ($query) => $query->where(fn ($search) => $search
                    ->where('name', 'like', "%{$searchTerm}%")->orWhere('item_code', 'like', "%{$searchTerm}%")))
                ->orderBy('name')->limit(50)->get(['id', 'item_code', 'name', 'units_backup', 'unit']),
        ]);
    }

    public function store(StoreStationItemRequest $request): JsonResponse
    {
        $stationItem = StationItem::query()->create($request->validated());

        return response()->json(['message' => 'Item assigned to station successfully.', 'station_item' => (new StationItemResource($stationItem->load(['station', 'item'])))->resolve()], 201);
    }

    public function show(StationItem $stationItem): JsonResponse
    {
        return response()->json(['station_item' => (new StationItemResource($stationItem->load(['station', 'item'])))->resolve()]);
    }

    public function update(UpdateStationItemRequest $request, StationItem $stationItem): JsonResponse
    {
        DB::transaction(function () use ($request, $stationItem) {
            $locked = StationItem::query()->whereKey($stationItem->id)->lockForUpdate()->firstOrFail();
            $old = (int) round((float) $locked->quantity * 100);
            $new = (int) round((float) $request->validated('quantity') * 100);
            if ($old === $new) {
                return;
            }
            $before = $locked->quantity;
            $locked->update(['quantity' => $request->validated('quantity')]);
            $difference = $new - $old;
            $movement = InventoryMovement::query()->create([
                'station_item_id' => $locked->id,
                'item_id' => $locked->item_id,
                'quantity_change' => ($difference < 0 ? '-' : '').sprintf('%d.%02d', intdiv(abs($difference), 100), abs($difference) % 100),
                'type' => 'ADJUSTMENT',
                'actor_id' => $request->user()->id,
            ]);
            app(AuditLogService::class)->record(AuditModule::StationInventory, AuditAction::Updated, $locked->station,
                AuditEntity::StationItem, $locked->id,
                oldValues: ['quantity' => $before], newValues: ['quantity' => $locked->quantity, 'adjustment' => $movement->quantity_change],
                metadata: ['item_id' => $locked->item_id, 'item_code' => $locked->item->item_code,
                    'unit' => $locked->item->units_backup, 'movement_id' => $movement->id],
                eventKey: 'inventory:movement:'.$movement->id);
        });

        return response()->json(['message' => 'Station inventory updated successfully.', 'station_item' => (new StationItemResource($stationItem->fresh()->load(['station', 'item'])))->resolve()]);
    }

    public function destroy(StationItem $stationItem): JsonResponse
    {
        if ($stationItem->movements()->exists()) {
            return response()->json(['message' => 'This station inventory has movement history and cannot be removed.'], 409);
        }
        $stationItem->delete();

        return response()->json(['message' => 'Item removed from station successfully.']);
    }
}
