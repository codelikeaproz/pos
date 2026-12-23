<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmProductionRequest;
use App\Http\Requests\StoreProductionRequest;
use App\Http\Resources\ProductionResource;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\OperationalNotification;
use App\Models\Price;
use App\Models\Production;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductionController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'status' => ['nullable', 'in:DRAFT,PENDING_CONFIRMATION,CONFIRMED,CONFIRMED_WITH_VARIANCE'],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $user = $request->user();
        $search = trim($validated['search'] ?? '');
        $query = Production::query()->with(['station', 'recordedBy', 'confirmedBy'])->withCount('items');
        if ($user->role === UserRole::Production) {
            $this->stationAccess->stationId($user);
            $query->where('delivered_by_id', $user->id)->where('station_id', $user->station_id);
        } elseif ($user->role === UserRole::Costing) {
            $query->where('station_id', $this->stationAccess->stationId($user))
                ->where('status', '!=', Production::STATUS_DRAFT);
        } elseif ($user->role === UserRole::Manager) {
            $query->where('station_id', $this->stationAccess->stationId($user));
        } elseif (isset($validated['station_id'])) {
            $query->where('station_id', $validated['station_id']);
        }
        $query
            ->when(isset($validated['status']), fn ($q) => $q->whereIn('status', Production::storageStatuses($validated['status'])))
            ->when(isset($validated['from']), fn ($q) => $q->where(fn ($date) => $date
                ->where('production_date', '>=', $validated['from'])
                ->orWhere(fn ($legacy) => $legacy->whereNull('production_date')->where('delivered_at', '>=', Carbon::parse($validated['from'], 'Asia/Manila')->utc()))))
            ->when(isset($validated['to']), fn ($q) => $q->where(fn ($date) => $date
                ->where('production_date', '<=', $validated['to'])
                ->orWhere(fn ($legacy) => $legacy->whereNull('production_date')->where('delivered_at', '<', Carbon::parse($validated['to'], 'Asia/Manila')->addDay()->utc()))))
            ->when($search !== '', fn ($q) => $q->where(fn ($matches) => $matches->where('delivery_number', 'like', "%{$search}%")
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))
                ->orWhereHas('recordedBy', fn ($recorder) => $recorder->where('name', 'like', "%{$search}%"))
                ->orWhereHas('items', fn ($items) => $items->where('item_name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%"))));

        $dateRange = $this->matchingDateRange($query, 'delivered_at', 'production_date');
        $page = $query->orderByDesc('delivered_at')->orderByDesc('id')->paginate($this->pageSize($request))->withQueryString();

        return ProductionResource::collection($page)->additional(['meta' => ['date_range' => $dateRange]])->response();
    }

    public function options(Request $request): JsonResponse
    {
        if ($request->user()->role === UserRole::Production) {
            $this->stationAccess->stationId($request->user());
        }
        $search = trim($request->validate(['item_search' => ['nullable', 'string', 'max:100']])['item_search'] ?? '');

        return response()->json([
            'stations' => $request->user()->role === UserRole::Admin
                ? Station::query()->orderBy('name')->get(['id', 'name'])
                : Station::query()->whereKey($this->stationAccess->stationId($request->user()))->get(['id', 'name']),
            'items' => Item::query()->availableForProduction($request->user()->role === UserRole::Admin ? null : $request->user())
                ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%")))
                ->orderBy('name')->limit(50)->get(['id', 'item_code', 'name', 'units_backup', 'approval_status']),
        ]);
    }

    public function show(Request $request, Production $production): JsonResponse
    {
        $this->authorizeProduction($request, $production);

        return response()->json(['production' => $this->resource($request, $production)]);
    }

    public function store(StoreProductionRequest $request): JsonResponse
    {
        if ($request->user()->role === UserRole::Production) {
            $this->stationAccess->stationId($request->user());
        }
        $data = $request->validated();
        $production = DB::transaction(function () use ($request, $data) {
            $this->stationAccess->recheckManager($request->user());
            $stationId = $request->user()->role === UserRole::Admin ? ($data['stationId'] ?? null) : $this->stationAccess->stationId($request->user());
            if ($stationId === null) {
                throw ValidationException::withMessages(['stationId' => ['A Production Station is required.']]);
            }
            $station = Station::query()->whereKey($stationId)->lockForUpdate()->firstOrFail();
            $requested = collect($data['items'])->sortBy('itemId')->values();
            $items = Item::query()->whereIn('id', $requested->pluck('itemId'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $this->validateProducts($items, $requested->count(), $request->user(), $station->id);
            $production = Production::query()->create([
                'delivery_number' => 'PENDING-'.Str::random(24), 'status' => Production::STATUS_DRAFT,
                'station_id' => $station->id, 'delivered_by_id' => $request->user()->id,
                'sender_note' => $data['productionNote'] ?? null, 'delivered_at' => now(),
                'production_date' => $data['productionDate'] ?? now('Asia/Manila')->toDateString(),
            ]);
            $production->update(['delivery_number' => 'PRD'.$production->delivered_at->setTimezone('Asia/Manila')->format('Ymd').str_pad((string) $production->id, 6, '0', STR_PAD_LEFT)]);
            foreach ($requested as $line) {
                $item = $items->get($line['itemId']);
                $production->items()->create(['item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name, 'unit' => $item->units_backup, 'quantity_sent' => $line['quantity']]);
            }

            $this->auditProduction($production, AuditAction::Created, [], $this->draftState($production), 'created');

            return $production;
        });

        return response()->json(['message' => 'Production draft created.', 'production' => $this->resource($request, $production)], 201);
    }

    public function submit(Request $request, Production $production): JsonResponse
    {
        if ($request->user()->role === UserRole::Production) {
            $this->stationAccess->stationId($request->user());
        }
        $this->authorizeProduction($request, $production);
        [$production, $recipientCount] = DB::transaction(function () use ($request, $production) {
            $this->stationAccess->recheckManager($request->user());
            $locked = Production::query()->whereKey($production->id)->lockForUpdate()->firstOrFail();
            $this->authorizeProduction($request, $locked, editing: true);
            abort_unless($locked->status === Production::STATUS_DRAFT, 409, 'Only Draft Production records may be submitted.');
            $this->checkDraftRevision($request, $locked);
            $station = Station::query()->whereKey($locked->station_id)->lockForUpdate()->firstOrFail();
            $lines = $locked->items()->orderBy('item_id')->lockForUpdate()->get();
            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['items' => ['A Production record must contain at least one Product before submission.']]);
            }
            if ($lines->contains(fn ($line) => self::toCents((string) $line->quantity_sent) <= 0)) {
                throw ValidationException::withMessages(['items' => ['Every reported quantity must be greater than zero.']]);
            }
            $items = Item::query()->whereIn('id', $lines->pluck('item_id'))->orderBy('id')->lockForUpdate()->get();
            $this->validateProducts($items, $lines->count(), $request->user(), $station->id);
            $previousOwner = $locked->taken_over_by_id ?? $locked->delivered_by_id;
            $this->recordDraftTakeover($locked, $request->user());
            $locked->submitted_by_id = $request->user()->id;
            $locked->update(['status' => Production::STATUS_PENDING_CONFIRMATION, 'submitted_at' => now()]);
            $costingUsers = User::query()->whereIn('role', [UserRole::Costing->value, UserRole::Manager->value])->where('station_id', $locked->station_id)->where('is_active', true)->get();
            $productionDate = $locked->production_date ?? $locked->delivered_at->copy()->setTimezone('Asia/Manila')->toDateString();
            foreach ($costingUsers as $costingUser) {
                OperationalNotification::query()->create([
                    'recipient_user_id' => $costingUser->id, 'type' => 'PRODUCTION_SUBMITTED', 'title' => 'Production Awaiting Confirmation',
                    'message' => "{$request->user()->name} submitted {$locked->delivery_number} for confirmation at {$station->name} for {$productionDate} (".$lines->count().' product lines).', 'related_entity_type' => 'production', 'related_entity_id' => $locked->id,
                ]);
            }

            $this->auditTakeover($locked, $previousOwner, 'submit');
            $this->auditProduction($locked, AuditAction::Submitted, ['status' => Production::STATUS_DRAFT],
                $this->draftState($locked), 'submitted');

            return [$locked, $costingUsers->count()];
        });

        return response()->json([
            'message' => 'Production submitted for confirmation.',
            'warning' => $recipientCount === 0 ? 'No active Costing or Manager user is assigned to this Station. An Admin can still review the submission.' : null,
            'production' => $this->resource($request, $production),
        ]);
    }

    public function update(StoreProductionRequest $request, Production $production): JsonResponse
    {
        if ($request->user()->role === UserRole::Production) {
            $this->stationAccess->stationId($request->user());
        }
        $this->authorizeProduction($request, $production);
        $data = $request->validated();
        $production = DB::transaction(function () use ($request, $production, $data) {
            $this->stationAccess->recheckManager($request->user());
            $locked = Production::query()->whereKey($production->id)->lockForUpdate()->firstOrFail();
            $this->authorizeProduction($request, $locked, editing: true);
            abort_unless($locked->status === Production::STATUS_DRAFT, 409, 'Only Draft Production records may be edited.');
            $stationId = $request->user()->role === UserRole::Admin ? ($data['stationId'] ?? null) : $this->stationAccess->stationId($request->user());
            if ($stationId === null) {
                throw ValidationException::withMessages(['stationId' => ['A Production Station is required.']]);
            }
            $station = Station::query()->whereKey($stationId)->lockForUpdate()->firstOrFail();
            $requested = collect($data['items'])->sortBy('itemId')->values();
            $items = Item::query()->whereIn('id', $requested->pluck('itemId'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $this->validateProducts($items, $requested->count(), $request->user(), $station->id);
            $this->checkDraftRevision($request, $locked);
            $before = $this->draftState($locked);
            $previousOwner = $before['owner_id'];
            $this->recordDraftTakeover($locked, $request->user());
            $previousNote = $locked->sender_note;
            $locked->draft_revision++;
            $locked->update(['station_id' => $station->id, 'sender_note' => $data['productionNote'] ?? null, 'production_date' => $data['productionDate'] ?? $locked->production_date]);
            $locked->items()->delete();
            foreach ($requested as $line) {
                $item = $items->get($line['itemId']);
                $locked->items()->create(['item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name, 'unit' => $item->units_backup, 'quantity_sent' => $line['quantity']]);
            }

            $this->auditTakeover($locked, $previousOwner, 'revision:'.$locked->draft_revision);
            $after = $this->draftState($locked);
            if ($this->draftContent($before) !== $this->draftContent($after) || $previousNote !== $locked->sender_note) {
                $this->auditProduction($locked, AuditAction::Updated, $before, $after, 'revision:'.$locked->draft_revision);
            }

            return $locked;
        });

        return response()->json(['message' => 'Production draft updated.', 'production' => $this->resource($request, $production)]);
    }

    public function destroy(Request $request, Production $production): JsonResponse
    {
        $this->authorizeProduction($request, $production);
        $request->validate(['draftRevision' => ['required', 'integer', 'min:0']]);

        DB::transaction(function () use ($request, $production) {
            $this->stationAccess->recheckManager($request->user());
            $locked = Production::query()->lockForUpdate()->findOrFail($production->id);
            $this->authorizeProduction($request, $locked, editing: true);
            abort_unless($locked->status === Production::STATUS_DRAFT, 409, 'Only Draft Production records may be removed.');
            $this->checkDraftRevision($request, $locked);

            $locked->items()->delete();
            $locked->delete();
        });

        return response()->json(['message' => 'Production draft removed.']);
    }

    public function confirm(ConfirmProductionRequest $request, Production $production): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::Admin, UserRole::Costing, UserRole::Manager], true), 403);
        $this->stationAccess->stationId($request->user());
        $this->stationAccess->authorize($request->user(), $production->station_id);
        if ($request->user()->role === UserRole::Manager) {
            $this->authorizeProduction($request, $production);
        }
        $data = $request->validated();
        $production = DB::transaction(function () use ($request, $production, $data) {
            $this->stationAccess->recheckManager($request->user());
            $locked = Production::query()->whereKey($production->id)->lockForUpdate()->firstOrFail();
            $this->authorizeProduction($request, $locked);
            abort_unless($locked->status === Production::STATUS_PENDING_CONFIRMATION, 409, 'This Production record is not awaiting confirmation.');
            $submitted = collect($data['items'])->keyBy('id');
            $lines = $locked->items()->orderBy('item_id')->lockForUpdate()->get();
            if ($submitted->count() !== $lines->count() || $lines->contains(fn ($line) => ! $submitted->has($line->id))) {
                throw ValidationException::withMessages(['items' => ['Enter a confirmed quantity for every Production item.']]);
            }
            $station = Station::query()->whereKey($locked->station_id)->lockForUpdate()->firstOrFail();
            $stock = StationItem::query()->where('station_id', $locked->station_id)->whereIn('item_id', $lines->pluck('item_id'))->orderBy('item_id')->lockForUpdate()->get()->keyBy('item_id');
            $products = Item::query()->whereIn('id', $lines->pluck('item_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $this->validateProducts($products, $lines->count(), $request->user(), $station->id, allowPending: false);
            $prices = Price::query()->where('station_id', $station->id)->whereIn('item_id', $products->keys())
                ->where('is_active', true)->orderBy('item_id')->lockForUpdate()->get()->groupBy('item_id');
            foreach ($lines as $line) {
                if (Item::uppercase($products[$line->item_id]->units_backup) !== Item::uppercase($line->unit)) {
                    throw ValidationException::withMessages(['items' => ["{$line->item_name} was reported in {$line->unit}. Resolve the unit mismatch before confirming."]]);
                }
                $activePrices = $prices->get($line->item_id, collect());
                if ($activePrices->count() !== 1 || $activePrices->first()->amount <= 0) {
                    throw ValidationException::withMessages(['items' => ["{$line->item_name} needs exactly one active selling price above zero at this Station before confirming."]]);
                }
            }
            $hasVariance = false;
            $movementIds = [];
            foreach ($lines as $line) {
                $input = $submitted->get($line->id);
                $confirmed = self::toCents((string) $input['quantityConfirmed']);
                $reported = self::toCents((string) $line->quantity_sent);
                if ($confirmed !== $reported && blank($input['confirmationNote'] ?? null)) {
                    throw ValidationException::withMessages(['items' => ["A note is required for {$line->item_name} because the confirmed quantity differs."]]);
                }
                $hasVariance = $hasVariance || $confirmed !== $reported;
                $line->update(['quantity_received' => self::fromCents($confirmed), 'receiver_note' => filled($input['confirmationNote'] ?? null) ? trim($input['confirmationNote']) : null]);
                if ($confirmed === 0) {
                    continue;
                }
                $balance = $stock->get($line->item_id);
                $newQuantity = self::toCents($balance?->quantity ?? '0.00') + $confirmed;
                if ($newQuantity > 999_999_999_999) {
                    throw ValidationException::withMessages(['items' => ["{$line->item_name} would exceed the Station stock limit."]]);
                }
                if ($balance) {
                    $balance->update(['quantity' => self::fromCents($newQuantity)]);
                } else {
                    $balance = StationItem::query()->create(['station_id' => $locked->station_id, 'item_id' => $line->item_id, 'quantity' => self::fromCents($confirmed)]);
                }
                $movement = InventoryMovement::query()->create(['station_item_id' => $balance->id, 'item_id' => $line->item_id, 'quantity_change' => self::fromCents($confirmed), 'type' => 'PRODUCTION', 'reference_type' => 'production_item', 'reference_id' => $line->id, 'actor_id' => $request->user()->id]);
                $movementIds[$line->id] = $movement->id;
            }
            $locked->update(['status' => $hasVariance ? Production::STATUS_CONFIRMED_WITH_VARIANCE : Production::STATUS_CONFIRMED, 'received_by_id' => $request->user()->id, 'receiver_note' => $data['confirmationNote'] ?? null, 'received_at' => now()]);
            $recipients = User::query()->where('station_id', $locked->station_id)->where('role', UserRole::Manager->value)
                ->where('is_active', true)->pluck('id')->push($locked->delivered_by_id)->unique();
            foreach ($recipients as $recipient) {
                OperationalNotification::query()->create([
                    'recipient_user_id' => $recipient,
                    'type' => $hasVariance ? 'PRODUCTION_CONFIRMED_WITH_VARIANCE' : 'PRODUCTION_CONFIRMED',
                    'title' => $hasVariance ? 'Production Confirmed with Variance' : 'Production Confirmed',
                    'message' => $hasVariance
                        ? "{$locked->delivery_number} was confirmed with quantity discrepancies. Review the variance notes."
                        : "{$locked->delivery_number} was confirmed by {$request->user()->name}.",
                    'related_entity_type' => 'production', 'related_entity_id' => $locked->id,
                ]);
            }

            $this->auditProduction($locked, $hasVariance ? AuditAction::ConfirmedWithVariance : AuditAction::Confirmed,
                ['status' => Production::STATUS_PENDING_CONFIRMATION], $this->draftState($locked, $movementIds), 'confirmed');

            return $locked;
        });

        return response()->json(['message' => 'Production confirmed and inventory posted.', 'production' => $this->resource($request, $production)]);
    }

    private function draftState(Production $production, array $movementIds = []): array
    {
        return [
            'status' => $production->status,
            'station_id' => $production->station_id,
            'revision' => $production->draft_revision ?? 0,
            'owner_id' => $production->taken_over_by_id ?? $production->delivered_by_id,
            'production_date' => $production->production_date ?? $production->delivered_at->copy()->setTimezone('Asia/Manila')->toDateString(),
            'lines' => $production->items()->orderBy('item_id')->get()->map(function ($line) use ($movementIds) {
                $confirmed = $line->quantity_received;
                $reported = $line->quantity_sent;
                $result = $confirmed === null ? null : match (bccomp($confirmed, $reported, 2)) {
                    -1 => 'SHORT',
                    0 => 'MATCH',
                    1 => 'OVER',
                };

                return [
                    'item_id' => $line->item_id, 'line_id' => $line->id,
                    'unit' => $line->unit, 'item_code' => $line->item_code,
                    'reported' => $reported, 'confirmed' => $confirmed,
                    'variance' => $confirmed === null ? null : bcsub($confirmed, $reported, 2),
                    'result' => $result, 'note_recorded' => filled($line->receiver_note),
                    'movement_id' => $movementIds[$line->id] ?? null,
                ];
            })->all(),
        ];
    }

    private function draftContent(array $state): array
    {
        unset($state['revision'], $state['owner_id']);
        foreach ($state['lines'] as &$line) {
            unset($line['line_id']);
        }

        return $state;
    }

    private function auditTakeover(Production $production, int $previousOwner, string $operation): void
    {
        if ($production->taken_over_by_id !== null && $previousOwner !== $production->taken_over_by_id) {
            $this->auditProduction($production, AuditAction::TakenOver, ['owner_id' => $previousOwner],
                ['owner_id' => $production->taken_over_by_id], 'takeover:'.$operation);
        }
    }

    private function auditProduction(Production $production, AuditAction $action, array $before, array $after, string $operation): void
    {
        app(AuditLogService::class)->record(AuditModule::Production, $action, $production->station,
            AuditEntity::Production, $production->id, app(AuditLogService::class)->historicalReference($production->delivery_number),
            oldValues: $before, newValues: $after, metadata: array_filter([
                'recorder_id' => $production->delivered_by_id,
                'submitter_id' => $production->submitted_by_id,
                'confirmed_at' => $production->received_at?->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            ], fn ($value) => $value !== null),
            eventKey: 'production:'.$production->id.':'.$operation);
    }

    private function authorizeProduction(Request $request, Production $production, bool $editing = false): void
    {
        $user = $request->user();
        if ($user->role === UserRole::Production) {
            $this->stationAccess->stationId($user);
            abort_unless($production->delivered_by_id === $user->id && $production->station_id === $user->station_id, 404);
            abort_if($editing && $production->taken_over_by_id !== null, 409, 'A Manager is continuing this draft.');
        } elseif ($user->role === UserRole::Manager) {
            $this->stationAccess->stationId($user);
            $this->stationAccess->authorize($user, $production->station_id);
        } elseif ($user->role === UserRole::Costing) {
            $this->stationAccess->stationId($user);
            $this->stationAccess->authorize($user, $production->station_id);
            abort_if($production->status === Production::STATUS_DRAFT, 404);
        }
    }

    private function checkDraftRevision(Request $request, Production $production): void
    {
        $revision = $request->validate(['draftRevision' => ['sometimes', 'required', 'integer', 'min:0']])['draftRevision'] ?? null;
        abort_if($revision !== null && (int) $revision !== $production->draft_revision, 409, 'This draft changed. Reopen it before continuing.');
        abort_if($revision === null && $request->user()->role === UserRole::Manager && $production->delivered_by_id !== $request->user()->id, 409, 'Reopen this draft before continuing it.');
    }

    private function recordDraftTakeover(Production $production, User $user): void
    {
        if ($user->role === UserRole::Manager && $production->delivered_by_id !== $user->id && $production->taken_over_by_id !== $user->id) {
            $production->taken_over_by_id = $user->id;
            $production->taken_over_at = now();
        }
    }

    private function validateProducts(Collection $items, int $count, User $user, int $stationId, bool $allowPending = true): void
    {
        if ($items->count() !== $count || $items->contains(fn (Item $item) => ! $item->is_active || (
            $item->approval_status !== Item::APPROVAL_APPROVED
            && ! ($allowPending && in_array($user->role, [UserRole::Production, UserRole::Manager], true)
                && $item->approval_status === Item::APPROVAL_PENDING
                && $item->created_by_id === $user->id && $item->requested_by_station_id === $stationId)
        ))) {
            throw ValidationException::withMessages(['items' => ['Use active approved Products or your own Pending Products at this Station. Products must be approved before confirmation.']]);
        }
    }

    private function resource(Request $request, Production $production): array
    {
        $production->load(['station', 'recordedBy', 'confirmedBy', 'items.item'])->loadCount('items');
        if (in_array($request->user()->role, [UserRole::Admin, UserRole::Costing, UserRole::Manager], true)) {
            $production->setRelation('reviewPrices', Price::query()->where('station_id', $production->station_id)
                ->whereIn('item_id', $production->items->pluck('item_id'))->where('is_active', true)->get()->groupBy('item_id'));
        }

        return (new ProductionResource($production))->resolve($request);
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
