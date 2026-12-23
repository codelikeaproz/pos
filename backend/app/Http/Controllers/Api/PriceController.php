<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePriceRequest;
use App\Http\Resources\PriceResource;
use App\Models\Item;
use App\Models\Price;
use App\Models\Station;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PriceController extends Controller
{
    public function __construct(private readonly StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'item_id' => ['nullable', 'integer', 'exists:items,id'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
        ]);
        $search = trim($validated['search'] ?? '');
        $statusSort = $request->validate(['status_sort' => ['nullable', 'in:asc,desc']])['status_sort'] ?? null;
        $prices = $this->stationAccess->apply(Price::query(), $request->user(), 'station_id', isset($validated['station_id']) ? (int) $validated['station_id'] : null)
            ->with(['item', 'station'])
            ->when(isset($validated['item_id']), fn ($query) => $query->where('item_id', $validated['item_id']))
            ->when($search !== '', fn ($query) => $query->whereHas('item', fn ($items) => $items
                ->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%")))
            ->when($statusSort, fn ($query) => $query->orderBy('is_active', $statusSort === 'asc' ? 'desc' : 'asc'))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate($this->pageSize($request))->withQueryString();

        return PriceResource::collection($prices)->response();
    }

    public function options(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
        ]);
        $search = trim($validated['search'] ?? '');
        $user = $request->user()->loadMissing('station');
        $stationId = $this->stationAccess->stationId($user, isset($validated['station_id']) ? (int) $validated['station_id'] : null);

        return response()->json([
            'items' => Item::query()->where('is_active', true)->where('approval_status', Item::APPROVAL_APPROVED)
                ->with(['prices' => fn ($prices) => $prices->where('station_id', $stationId)->where('is_active', true)])
                ->when($search !== '', fn ($query) => $query->where(fn ($items) => $items
                    ->where('item_code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%")))
                ->orderBy('name')->orderBy('item_code')->limit(50)->get(['id', 'item_code', 'name'])
                ->map(fn (Item $item) => [
                    'id' => $item->id,
                    'item_code' => $item->item_code,
                    'name' => $item->name,
                    'current_price' => $item->prices->count() === 1 ? $item->prices->first()->amount : null,
                    'price_conflict' => $item->prices->count() > 1,
                ]),
            'stations' => $user->role === UserRole::Admin ? Station::query()->orderBy('name')->get(['id', 'name']) : [],
            'station' => $user->role !== UserRole::Admin && $user->station
                ? ['id' => $user->station->id, 'name' => $user->station->name]
                : null,
        ]);
    }

    public function store(StorePriceRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $stationId = $this->targetStationId($request, $validated['station_id'] ?? null);
        $price = DB::transaction(function () use ($request, $validated, $stationId) {
            $this->stationAccess->recheckManager($request->user());
            Station::query()->whereKey($stationId)->lockForUpdate()->firstOrFail();
            $item = Item::query()->whereKey($validated['item_id'])->lockForUpdate()->firstOrFail();
            abort_unless($item->is_active && $item->approval_status === Item::APPROVAL_APPROVED, 409, 'Approve and activate this Product before setting a Price.');
            $prices = $item->prices()->where('station_id', $stationId);
            $active = (clone $prices)->where('is_active', true)->limit(2)->get();
            if ($active->count() > 1) {
                abort(409, 'This Product has conflicting active prices at this Station.');
            }
            $amount = number_format((float) $validated['amount'], 2, '.', '');
            if ($active->count() === 1 && $active->first()->amount === $amount) {
                throw ValidationException::withMessages(['amount' => ['This is already the active price for this Product at this Station.']]);
            }
            (clone $prices)->where('is_active', true)->update(['is_active' => false]);

            $price = $item->prices()->create(['station_id' => $stationId, 'amount' => $amount, 'is_active' => true])
                ->load(['item', 'station']);
            app(AuditLogService::class)->recordPrice($price, $item, $active->first(), AuditAction::Created);

            return $price;
        });

        return response()->json(['message' => 'Price added and activated.', 'price' => (new PriceResource($price))->resolve()], 201);
    }

    public function activate(Request $request, Price $price): JsonResponse
    {
        if ($request->user()->role === UserRole::Manager) {
            $this->stationAccess->stationId($request->user());
        }
        $this->stationAccess->authorize($request->user(), $price->station_id);
        $activePrice = DB::transaction(function () use ($request, $price) {
            $this->stationAccess->recheckManager($request->user());
            Station::query()->whereKey($price->station_id)->lockForUpdate()->firstOrFail();
            $item = Item::query()->whereKey($price->item_id)->lockForUpdate()->firstOrFail();
            abort_unless($item->is_active && $item->approval_status === Item::APPROVAL_APPROVED, 409, 'Approve and activate this Product before setting a Price.');
            $prices = $item->prices()->where('station_id', $price->station_id);
            $target = (clone $prices)->whereKey($price->id)->firstOrFail();
            $active = (clone $prices)->where('is_active', true)->limit(2)->get();
            if ($active->count() > 1) {
                abort(409, 'This Product has conflicting active prices at this Station.');
            }
            if ($target->is_active) {
                abort(409, 'This price is already active.');
            }
            (clone $prices)->where('is_active', true)->update(['is_active' => false]);
            $target->update(['is_active' => true]);

            app(AuditLogService::class)->recordPrice($target, $item, $active->first(), AuditAction::Activated);

            return $target->load(['item', 'station']);
        });

        return response()->json(['message' => 'Price activated.', 'price' => (new PriceResource($activePrice))->resolve()]);
    }

    private function targetStationId(Request $request, mixed $requested): int
    {
        if ($request->user()->role === UserRole::Admin && ! $requested) {
            throw ValidationException::withMessages(['station_id' => ['Select a Station.']]);
        }

        return (int) $this->stationAccess->stationId($request->user(), $requested ? (int) $requested : null);
    }
}
