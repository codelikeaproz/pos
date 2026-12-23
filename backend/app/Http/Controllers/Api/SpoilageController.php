<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSpoilageRequest;
use App\Http\Resources\SpoilageResource;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Spoilage;
use App\Models\Station;
use App\Models\StationItem;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SpoilageController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
        ]);
        $stationId = $this->stationAccess->stationId($request->user(), isset($validated['station_id']) ? (int) $validated['station_id'] : null);
        $search = trim($validated['search'] ?? '');
        $spoilages = Spoilage::query()->with(['station', 'recordedBy'])->withCount('items')
            ->when($stationId, fn ($query) => $query->where('station_id', $stationId))
            ->when(isset($validated['from_date']), fn ($query) => $query->where('spoiled_at', '>=',
                CarbonImmutable::parse($validated['from_date'], 'Asia/Manila')->startOfDay()->utc()))
            ->when(isset($validated['to_date']), fn ($query) => $query->where('spoiled_at', '<',
                CarbonImmutable::parse($validated['to_date'], 'Asia/Manila')->addDay()->startOfDay()->utc()))
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->where('spoilage_number', 'like', "%{$search}%")
                ->orWhere('reason', 'like', "%{$search}%")
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))
                ->orWhereHas('recordedBy', fn ($user) => $user->where('name', 'like', "%{$search}%"))));

        $dateRange = $this->matchingDateRange($spoilages, 'spoiled_at');
        $page = $spoilages->orderByDesc('spoiled_at')->orderByDesc('id')->paginate($this->pageSize($request))->withQueryString();

        return SpoilageResource::collection($page)->additional(['meta' => ['date_range' => $dateRange]])->response();
    }

    public function options(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'item_search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['item_search'] ?? '');
        $stationId = $this->stationAccess->stationId($request->user(), isset($validated['station_id']) ? (int) $validated['station_id'] : null);
        $stock = $stationId ? StationItem::query()->with('item')
            ->where('station_items.station_id', $stationId)->where('station_items.quantity', '>', 0)
            ->when($search !== '', fn ($query) => $query->whereHas('item', fn ($item) => $item
                ->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%")))
            ->join('items', 'items.id', '=', 'station_items.item_id')
            ->select('station_items.*')->orderBy('items.name')->limit(50)->get() : collect();

        return response()->json([
            'stations' => $request->user()->role === UserRole::Manager ? Station::query()->whereKey($stationId)->get(['id', 'name']) : Station::query()->orderBy('name')->get(['id', 'name']),
            'items' => $stock->map(fn ($row) => [
                'id' => $row->item_id,
                'itemCode' => $row->item->item_code,
                'name' => $row->item->name,
                'unit' => $row->item->units_backup,
                'available' => $row->quantity,
            ]),
        ]);
    }

    public function show(Request $request, Spoilage $spoilage): JsonResponse
    {
        $this->stationAccess->authorize($request->user(), $spoilage->station_id);

        return response()->json(['spoilage' => (new SpoilageResource($spoilage->load(['station', 'recordedBy', 'items'])->loadCount('items')))->resolve($request)]);
    }

    public function store(StoreSpoilageRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($request->user()->role === UserRole::Manager) {
            $data['stationId'] = $this->stationAccess->stationId($request->user());
        }
        $spoilage = DB::transaction(function () use ($request, $data) {
            $this->stationAccess->recheckManager($request->user());
            $incidentDate = $data['incidentDate'] ?? CarbonImmutable::now('Asia/Manila')->toDateString();
            $requested = collect($data['items'])->sortBy('itemId')->values();
            Station::query()->whereKey($data['stationId'])->sharedLock()->firstOrFail();
            // Match checkout and Production: lock StationItem rows in Item order before Item rows.
            $stock = StationItem::query()->where('station_id', $data['stationId'])
                ->whereIn('item_id', $requested->pluck('itemId'))->orderBy('item_id')->lockForUpdate()->get()->keyBy('item_id');
            if ($stock->count() !== $requested->count()) {
                throw ValidationException::withMessages(['items' => ['Every Item must be assigned to the selected Station.']]);
            }
            $items = Item::query()->whereIn('id', $requested->pluck('itemId'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $shortages = [];
            foreach ($requested as $line) {
                $available = self::toCents($stock->get($line['itemId'])->quantity);
                if (self::toCents((string) $line['quantity']) > $available) {
                    $shortages[] = ['itemId' => $line['itemId'], 'available' => $stock->get($line['itemId'])->quantity];
                }
            }
            if ($shortages !== []) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Available inventory changed. Review the spoilage quantities and submit again.',
                    'currentStock' => $shortages,
                ], 409));
            }

            $spoilage = Spoilage::query()->create([
                'spoilage_number' => 'PENDING-'.Str::random(24),
                'station_id' => $data['stationId'],
                'recorded_by_id' => $request->user()->id,
                'reason' => $data['reason'] ?? null,
                'spoiled_at' => isset($data['incidentDate'])
                    ? CarbonImmutable::createFromFormat('!Y-m-d', $incidentDate, 'Asia/Manila')->utc()
                    : now(),
            ]);
            $spoilage->spoilage_number = 'SPL'.str_replace('-', '', $incidentDate).str_pad((string) $spoilage->id, 6, '0', STR_PAD_LEFT);
            // Explicitly retain the incident timestamp on MariaDB with implicit TIMESTAMP updates.
            Spoilage::query()->whereKey($spoilage->id)->update([
                'spoilage_number' => $spoilage->spoilage_number,
                'spoiled_at' => DB::raw('spoiled_at'),
            ]);

            $auditLines = [];
            foreach ($requested as $line) {
                $item = $items->get($line['itemId']);
                $balance = $stock->get($line['itemId']);
                $quantity = self::toCents((string) $line['quantity']);
                $detail = $spoilage->items()->create([
                    'item_id' => $item->id,
                    'quantity' => self::fromCents($quantity),
                    'item_code' => $item->item_code,
                    'item_name' => $item->name,
                    'unit' => $item->units_backup,
                ]);
                $before = $balance->quantity;
                $balance->update(['quantity' => self::fromCents(self::toCents($balance->quantity) - $quantity)]);
                $movement = InventoryMovement::query()->create([
                    'station_item_id' => $balance->id,
                    'item_id' => $item->id,
                    'quantity_change' => '-'.self::fromCents($quantity),
                    'type' => 'SPOILAGE',
                    'reference_type' => 'spoilage_item',
                    'reference_id' => $detail->id,
                    'actor_id' => $request->user()->id,
                ]);
                $auditLines[] = [
                    'item_id' => $item->id, 'line_id' => $detail->id, 'movement_id' => $movement->id,
                    'unit' => $detail->unit, 'item_code' => $detail->item_code,
                    'spoiled' => $detail->quantity, 'before' => $before, 'after' => $balance->quantity,
                ];
            }

            app(AuditLogService::class)->record(AuditModule::Spoilage, AuditAction::Created, $spoilage->station,
                AuditEntity::Spoilage, $spoilage->id, $spoilage->spoilage_number,
                newValues: ['line_count' => $requested->count(), 'incident_date' => $incidentDate, 'lines' => $auditLines], metadata: ['reason_recorded' => filled($spoilage->reason)],
                eventKey: 'spoilage:'.$spoilage->id);

            return $spoilage->load(['station', 'recordedBy', 'items'])->loadCount('items');
        });

        return response()->json(['message' => 'Spoilage recorded.', 'spoilage' => (new SpoilageResource($spoilage))->resolve($request)], 201);
    }

    private static function toCents(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    private static function fromCents(int $value): string
    {
        return intdiv($value, 100).'.'.str_pad((string) ($value % 100), 2, '0', STR_PAD_LEFT);
    }
}
