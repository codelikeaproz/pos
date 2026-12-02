<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReceiveItemDeliveryRequest;
use App\Http\Requests\StoreItemDeliveryRequest;
use App\Http\Resources\ItemDeliveryResource;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\ItemDelivery;
use App\Models\OperationalNotification;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use App\Services\StationAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ItemDeliveryController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'status' => ['nullable', 'in:DRAFT,PENDING_RECEIPT,RECEIVED,RECEIVED_WITH_VARIANCE'],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $user = $request->user();
        $search = trim($validated['search'] ?? '');
        $query = ItemDelivery::query()->with(['station', 'deliveredBy', 'receivedBy'])->withCount('items');
        if ($user->role === UserRole::Production) {
            $this->stationAccess->stationId($user);
            $query->where('delivered_by_id', $user->id);
        } elseif ($user->role === UserRole::Manager) {
            $query->where('station_id', $this->stationAccess->stationId($user))
                ->where('status', '!=', ItemDelivery::STATUS_DRAFT);
        } elseif (isset($validated['station_id'])) {
            $query->where('station_id', $validated['station_id']);
        }
        $deliveries = $query
            ->when(isset($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->when(isset($validated['from']), fn ($q) => $q->whereDate('delivered_at', '>=', $validated['from']))
            ->when(isset($validated['to']), fn ($q) => $q->whereDate('delivered_at', '<=', $validated['to']))
            ->when($search !== '', fn ($q) => $q->where(fn ($matches) => $matches->where('delivery_number', 'like', "%{$search}%")
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))
                ->orWhereHas('deliveredBy', fn ($sender) => $sender->where('name', 'like', "%{$search}%"))))
            ->orderByDesc('delivered_at')->orderByDesc('id')->paginate($this->pageSize($request))->withQueryString();

        return ItemDeliveryResource::collection($deliveries)->response();
    }

    public function options(Request $request): JsonResponse
    {
        if ($request->user()->role === UserRole::Production) {
            $this->stationAccess->stationId($request->user());
        }
        $search = trim($request->validate(['item_search' => ['nullable', 'string', 'max:100']])['item_search'] ?? '');

        return response()->json([
            'stations' => Station::query()->orderBy('name')->get(['id', 'name']),
            'items' => Item::query()->where('is_active', true)
                ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches->where('name', 'like', "%{$search}%")->orWhere('item_code', 'like', "%{$search}%")))
                ->orderBy('name')->limit(50)->get(['id', 'item_code', 'name', 'units_backup']),
        ]);
    }

    public function show(Request $request, ItemDelivery $itemDelivery): JsonResponse
    {
        $this->authorizeDelivery($request, $itemDelivery);

        return response()->json(['delivery' => $this->resource($request, $itemDelivery)]);
    }

    public function store(StoreItemDeliveryRequest $request): JsonResponse
    {
        if ($request->user()->role === UserRole::Production) {
            $this->stationAccess->stationId($request->user());
        }
        $data = $request->validated();
        $delivery = DB::transaction(function () use ($request, $data) {
            $station = Station::query()->whereKey($data['stationId'])->lockForUpdate()->firstOrFail();
            $requested = collect($data['items'])->sortBy('itemId')->values();
            $items = Item::query()->whereIn('id', $requested->pluck('itemId'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($items->count() !== $requested->count() || $items->contains(fn ($item) => ! $item->is_active)) {
                throw ValidationException::withMessages(['items' => ['All delivery items must be active.']]);
            }
            $delivery = ItemDelivery::query()->create([
                'delivery_number' => 'PENDING-'.Str::random(24), 'status' => ItemDelivery::STATUS_DRAFT,
                'station_id' => $station->id, 'delivered_by_id' => $request->user()->id,
                'sender_note' => $data['senderNote'] ?? null, 'delivered_at' => now(),
            ]);
            $delivery->update(['delivery_number' => 'DEL'.$delivery->delivered_at->setTimezone('Asia/Manila')->format('Ymd').str_pad((string) $delivery->id, 6, '0', STR_PAD_LEFT)]);
            foreach ($requested as $line) {
                $item = $items->get($line['itemId']);
                $delivery->items()->create(['item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name, 'unit' => $item->units_backup, 'quantity_sent' => $line['quantity']]);
            }

            return $delivery;
        });

        return response()->json(['message' => 'Delivery draft created.', 'delivery' => $this->resource($request, $delivery)], 201);
    }

    public function submit(Request $request, ItemDelivery $itemDelivery): JsonResponse
    {
        if ($request->user()->role === UserRole::Production) {
            $this->stationAccess->stationId($request->user());
        }
        abort_unless($request->user()->role === UserRole::Admin || $itemDelivery->delivered_by_id === $request->user()->id, 404);
        $delivery = DB::transaction(function () use ($itemDelivery) {
            $locked = ItemDelivery::query()->whereKey($itemDelivery->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === ItemDelivery::STATUS_DRAFT, 409, 'Only Draft deliveries may be submitted.');
            $station = Station::query()->whereKey($locked->station_id)->lockForUpdate()->firstOrFail();
            $lines = $locked->items()->orderBy('item_id')->lockForUpdate()->get();
            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['items' => ['A Delivery must contain at least one Item before submission.']]);
            }
            if ($lines->contains(fn ($line) => self::toCents((string) $line->quantity_sent) <= 0)) {
                throw ValidationException::withMessages(['items' => ['Every sent quantity must be greater than zero.']]);
            }
            $items = Item::query()->whereIn('id', $lines->pluck('item_id'))->orderBy('id')->lockForUpdate()->get();
            if ($items->count() !== $lines->count() || $items->contains(fn ($item) => ! $item->is_active)) {
                throw ValidationException::withMessages(['items' => ['All delivery items must still be active when the Draft is submitted.']]);
            }
            $locked->update(['status' => ItemDelivery::STATUS_PENDING_RECEIPT, 'submitted_at' => now()]);
            $managers = User::query()->where('role', UserRole::Manager->value)->where('station_id', $locked->station_id)->where('is_active', true)->get();
            foreach ($managers as $manager) {
                OperationalNotification::query()->create([
                    'recipient_user_id' => $manager->id, 'type' => 'DELIVERY_SUBMITTED', 'title' => 'New Delivery Awaiting Receipt',
                    'message' => "{$locked->delivery_number} is awaiting receipt at {$station->name}.", 'related_entity_type' => 'item_delivery', 'related_entity_id' => $locked->id,
                ]);
            }

            return $locked;
        });

        return response()->json(['message' => 'Delivery submitted for receipt.', 'delivery' => $this->resource($request, $delivery)]);
    }

    public function update(StoreItemDeliveryRequest $request, ItemDelivery $itemDelivery): JsonResponse
    {
        if ($request->user()->role === UserRole::Production) {
            $this->stationAccess->stationId($request->user());
        }
        abort_unless($request->user()->role === UserRole::Admin || $itemDelivery->delivered_by_id === $request->user()->id, 404);
        $data = $request->validated();
        $delivery = DB::transaction(function () use ($itemDelivery, $data) {
            $locked = ItemDelivery::query()->whereKey($itemDelivery->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === ItemDelivery::STATUS_DRAFT, 409, 'Only Draft deliveries may be edited.');
            $station = Station::query()->whereKey($data['stationId'])->lockForUpdate()->firstOrFail();
            $requested = collect($data['items'])->sortBy('itemId')->values();
            $items = Item::query()->whereIn('id', $requested->pluck('itemId'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($items->count() !== $requested->count() || $items->contains(fn ($item) => ! $item->is_active)) {
                throw ValidationException::withMessages(['items' => ['All delivery items must be active.']]);
            }
            $locked->update(['station_id' => $station->id, 'sender_note' => $data['senderNote'] ?? null]);
            $locked->items()->delete();
            foreach ($requested as $line) {
                $item = $items->get($line['itemId']);
                $locked->items()->create(['item_id' => $item->id, 'item_code' => $item->item_code, 'item_name' => $item->name, 'unit' => $item->units_backup, 'quantity_sent' => $line['quantity']]);
            }

            return $locked;
        });

        return response()->json(['message' => 'Delivery draft updated.', 'delivery' => $this->resource($request, $delivery)]);
    }

    public function receive(ReceiveItemDeliveryRequest $request, ItemDelivery $itemDelivery): JsonResponse
    {
        abort_unless(in_array($request->user()->role, [UserRole::Admin, UserRole::Manager], true), 403);
        $this->stationAccess->authorize($request->user(), $itemDelivery->station_id);
        $data = $request->validated();
        $delivery = DB::transaction(function () use ($request, $itemDelivery, $data) {
            $locked = ItemDelivery::query()->whereKey($itemDelivery->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === ItemDelivery::STATUS_PENDING_RECEIPT, 409, 'This Delivery is not awaiting receipt.');
            $submitted = collect($data['items'])->keyBy('id');
            $lines = $locked->items()->orderBy('item_id')->lockForUpdate()->get();
            if ($submitted->count() !== $lines->count() || $lines->contains(fn ($line) => ! $submitted->has($line->id))) {
                throw ValidationException::withMessages(['items' => ['Enter a received quantity for every Delivery item.']]);
            }
            $station = Station::query()->whereKey($locked->station_id)->lockForUpdate()->firstOrFail();
            $stock = StationItem::query()->where('station_id', $locked->station_id)->whereIn('item_id', $lines->pluck('item_id'))->orderBy('item_id')->lockForUpdate()->get()->keyBy('item_id');
            $hasVariance = false;
            foreach ($lines as $line) {
                $input = $submitted->get($line->id);
                $received = self::toCents((string) $input['quantityReceived']);
                $sent = self::toCents((string) $line->quantity_sent);
                if ($received !== $sent && blank($input['receiverNote'] ?? null)) {
                    throw ValidationException::withMessages(['items' => ["A note is required for {$line->item_name} because the received quantity differs."]]);
                }
                $hasVariance = $hasVariance || $received !== $sent;
                $line->update(['quantity_received' => self::fromCents($received), 'receiver_note' => filled($input['receiverNote'] ?? null) ? trim($input['receiverNote']) : null]);
                if ($received === 0) {
                    continue;
                }
                $balance = $stock->get($line->item_id);
                if ($balance) {
                    $balance->update(['quantity' => self::fromCents(self::toCents($balance->quantity) + $received)]);
                } else {
                    $balance = StationItem::query()->create(['station_id' => $locked->station_id, 'item_id' => $line->item_id, 'quantity' => self::fromCents($received)]);
                }
                InventoryMovement::query()->create(['station_item_id' => $balance->id, 'item_id' => $line->item_id, 'quantity_change' => self::fromCents($received), 'type' => 'DELIVERY', 'reference_type' => 'item_delivery_item', 'reference_id' => $line->id, 'actor_id' => $request->user()->id]);
            }
            $locked->update(['status' => $hasVariance ? ItemDelivery::STATUS_RECEIVED_WITH_VARIANCE : ItemDelivery::STATUS_RECEIVED, 'received_by_id' => $request->user()->id, 'receiver_note' => $data['receiverNote'] ?? null, 'received_at' => now()]);
            OperationalNotification::query()->create([
                'recipient_user_id' => $locked->delivered_by_id, 'type' => 'DELIVERY_RECEIVED', 'title' => 'Delivery Receipt Confirmed',
                'message' => "{$locked->delivery_number} for {$station->name} was ".($hasVariance ? 'received with variance.' : 'received.'), 'related_entity_type' => 'item_delivery', 'related_entity_id' => $locked->id,
            ]);

            return $locked;
        });

        return response()->json(['message' => 'Delivery receipt confirmed and inventory posted.', 'delivery' => $this->resource($request, $delivery)]);
    }

    private function authorizeDelivery(Request $request, ItemDelivery $delivery): void
    {
        $user = $request->user();
        if ($user->role === UserRole::Production) {
            $this->stationAccess->stationId($user);
            abort_unless($delivery->delivered_by_id === $user->id, 404);
        } elseif ($user->role === UserRole::Manager) {
            $this->stationAccess->authorize($user, $delivery->station_id);
            abort_if($delivery->status === ItemDelivery::STATUS_DRAFT, 404);
        }
    }

    private function resource(Request $request, ItemDelivery $delivery): array
    {
        return (new ItemDeliveryResource($delivery->load(['station', 'deliveredBy', 'receivedBy', 'items'])->loadCount('items')))->resolve($request);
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
