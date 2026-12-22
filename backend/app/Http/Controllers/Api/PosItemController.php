<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PosItemResource;
use App\Http\Resources\PosStationInventoryResource;
use App\Models\StationItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PosItemController extends Controller
{
    public function shortcuts(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $user = $request->user()->loadMissing('station');
        if (! $user->station_id || ! $user->station) {
            return response()->json(['message' => 'This account is not assigned to a station.'], 409);
        }
        $search = $request->string('search')->trim()->toString();
        $activePrices = fn ($prices) => $prices->where('station_id', $user->station_id)->where('is_active', true);
        $items = StationItem::query()->with(['item.prices' => $activePrices])->where('station_items.station_id', $user->station_id)
            ->whereHas('item', fn ($query) => $query->where('is_active', true)->where('approval_status', 'APPROVED')
                ->whereHas('prices', $activePrices, '=', 1)
                ->whereHas('prices', fn ($prices) => $activePrices($prices)->where('amount', '>', 0))
                ->when($search !== '', fn ($match) => $match->where(fn ($values) => $values
                    ->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%")->orWhere('station_item_shortcuts.shortcut', $search))))
            ->join('station_item_shortcuts', fn ($join) => $join->on('station_item_shortcuts.station_id', '=', 'station_items.station_id')
                ->on('station_item_shortcuts.item_id', '=', 'station_items.item_id'))
            ->select('station_items.*', 'station_item_shortcuts.shortcut as station_shortcut')
            ->when($search !== '', fn ($query) => $query->orderByRaw('CASE WHEN station_item_shortcuts.shortcut = ? THEN 0 ELSE 1 END', [$search]))
            ->orderBy('station_item_shortcuts.shortcut')->limit(100)->get();

        return response()->json(['items' => PosItemResource::collection($items)->resolve($request)]);
    }

    public function stationInventory(Request $request): JsonResponse
    {
        $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $user = $request->user()->loadMissing('station');
        if (! $user->station_id || ! $user->station) {
            return response()->json(['message' => 'This account is not assigned to a station.'], 409);
        }

        $search = $request->string('search')->trim()->toString();
        $stationItems = StationItem::query()
            ->with('item')
            ->where('station_id', $user->station_id)
            ->when($search !== '', fn ($query) => $query->whereHas('item', fn ($items) => $items
                ->where('name', 'like', "%{$search}%")
                ->orWhere('item_code', 'like', "%{$search}%")))
            ->join('items', 'items.id', '=', 'station_items.item_id')
            ->select('station_items.*')
            ->withMovementSummary()
            ->orderBy('items.name')->orderBy('station_items.id')
            ->paginate($this->pageSize($request, 15))->withQueryString();

        return PosStationInventoryResource::collection($stationItems)
            ->additional(['station' => ['id' => $user->station->id, 'name' => $user->station->name]])
            ->response();
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $user = $request->user()->loadMissing('station');

        if (! $user->station_id || ! $user->station) {
            return response()->json([
                'message' => 'This account is not assigned to a station.',
            ], 409);
        }

        $searchTerm = $request->string('search')->trim()->toString();
        $activePrices = fn ($prices) => $prices->where('station_id', $user->station_id)->where('is_active', true);
        $stationItems = StationItem::query()
            ->with(['item.prices' => $activePrices])
            ->where('station_items.station_id', $user->station_id)
            ->whereHas('item', fn ($query) => $query->where('is_active', true)->where('approval_status', 'APPROVED')
                ->whereHas('prices', $activePrices, '=', 1)
                ->whereHas('prices', fn ($prices) => $activePrices($prices)->where('amount', '>', 0)))
            ->when($searchTerm !== '', fn ($query) => $query->whereHas('item', fn ($itemQuery) => $itemQuery
                ->where('name', 'like', "%{$searchTerm}%")
                ->orWhere('item_code', 'like', "%{$searchTerm}%")
                ->orWhere('station_item_shortcuts.shortcut', $searchTerm)
                ->orWhere('units_backup', 'like', "%{$searchTerm}%")))
            ->join('items', 'items.id', '=', 'station_items.item_id')
            ->leftJoin('station_item_shortcuts', fn ($join) => $join->on('station_item_shortcuts.station_id', '=', 'station_items.station_id')
                ->on('station_item_shortcuts.item_id', '=', 'station_items.item_id'))
            ->select('station_items.*', 'station_item_shortcuts.shortcut as station_shortcut')
            ->when($searchTerm !== '', fn ($query) => $query->orderByRaw('CASE WHEN LOWER(items.item_code) = LOWER(?) THEN 0 ELSE 1 END', [$searchTerm]))
            ->orderBy('items.name')
            ->paginate($this->pageSize($request, 15))
            ->withQueryString();

        return PosItemResource::collection($stationItems)
            ->additional([
                'station' => [
                    'id' => $user->station->id,
                    'name' => $user->station->name,
                ],
            ])
            ->response();
    }
}
