<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemVoid;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderVoidService
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function full(Order $order, User $actor, string $reason): Order
    {
        return DB::transaction(function () use ($order, $actor, $reason) {
            $locked = $this->eligibleOrder($order, $actor);
            $before = $this->auditState($locked);
            $reversals = [];
            $items = OrderItem::query()->where('order_id', $locked->id)->orderBy('id')->lockForUpdate()->get();
            foreach ($items as $item) {
                $remaining = $this->remainingQuantityCents($item);
                if ($remaining > 0) {
                    $reversals[] = $this->reverseItem($locked, $item, $remaining, $actor, $reason);
                }
            }
            $locked->update(['status' => 'VOIDED', 'voided_by_id' => $actor->id, 'voided_at' => now(), 'void_reason' => $reason]);
            $this->auditVoid($locked, $before, $reversals, $reason);

            return $this->load($locked);
        });
    }

    public function item(Order $order, OrderItem $orderItem, User $actor, string $quantity, string $reason): Order
    {
        return DB::transaction(function () use ($order, $orderItem, $actor, $quantity, $reason) {
            $locked = $this->eligibleOrder($order, $actor);
            $before = $this->auditState($locked);
            abort_if((float) $locked->discount_amount > 0, 409, 'Partially voiding a Senior-discounted Order is not supported. Void the full transaction instead.');
            $item = OrderItem::query()->whereKey($orderItem->id)->where('order_id', $locked->id)->lockForUpdate()->firstOrFail();
            $requested = $this->cents($quantity);
            abort_if($requested > $this->remainingQuantityCents($item), 409, 'Void quantity exceeds the remaining sold quantity.');
            $reversal = $this->reverseItem($locked, $item, $requested, $actor, $reason);

            $allVoided = OrderItem::query()->where('order_id', $locked->id)->get()->every(fn (OrderItem $line) => $this->remainingQuantityCents($line) === 0);
            $locked->update($allVoided
                ? ['status' => 'VOIDED', 'voided_by_id' => $actor->id, 'voided_at' => now(), 'void_reason' => $reason]
                : ['status' => 'PARTIALLY_VOIDED']);
            $this->auditVoid($locked, $before, [$reversal], $reason);

            return $this->load($locked);
        });
    }

    /** @param array<int, array{orderItemId: int, quantity: string}> $items */
    public function items(Order $order, User $actor, array $items, string $reason): Order
    {
        return DB::transaction(function () use ($order, $actor, $items, $reason) {
            $locked = $this->eligibleOrder($order, $actor);
            $before = $this->auditState($locked);
            abort_if((float) $locked->discount_amount > 0, 409, 'Partially voiding a Senior-discounted Order is not supported. Void the full transaction instead.');
            $requested = collect($items)->keyBy('orderItemId');
            $lockedItems = OrderItem::query()->where('order_id', $locked->id)->whereIn('id', $requested->keys())->orderBy('id')->lockForUpdate()->get();
            abort_if($lockedItems->count() !== $requested->count(), 422, 'One or more selected items do not belong to this Order.');

            foreach ($lockedItems as $item) {
                $quantity = $this->cents($requested->get($item->id)['quantity']);
                abort_if($quantity > $this->remainingQuantityCents($item), 409, "Void quantity for {$item->item_name} exceeds the remaining sold quantity.");
            }
            $reversals = $lockedItems->map(fn (OrderItem $item) => $this->reverseItem(
                $locked, $item, $this->cents($requested->get($item->id)['quantity']), $actor, $reason,
            ))->all();

            $allVoided = OrderItem::query()->where('order_id', $locked->id)->get()->every(fn (OrderItem $line) => $this->remainingQuantityCents($line) === 0);
            $locked->update($allVoided
                ? ['status' => 'VOIDED', 'voided_by_id' => $actor->id, 'voided_at' => now(), 'void_reason' => $reason]
                : ['status' => 'PARTIALLY_VOIDED']);
            $this->auditVoid($locked, $before, $reversals, $reason);

            return $this->load($locked);
        });
    }

    private function eligibleOrder(Order $order, User $actor): Order
    {
        $this->stationAccess->recheckManager($actor);
        $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
        $this->stationAccess->authorize($actor, $locked->station_id);
        abort_if($actor->role->value === 'cashier' && ($actor->station_id !== $locked->station_id || $actor->id !== $locked->cashier_id), 404);
        abort_if($locked->transaction_type === 'MISC', 409, 'MISC reversal is not available.');
        abort_if($locked->status === 'VOIDED', 409, 'This Order is already fully voided.');
        abort_if($locked->remitted_at !== null, 409, 'A remitted Cash Order cannot be voided.');
        abort_if($locked->refunds()->exists(), 409, 'An Order with a posted Refund cannot be voided.');
        abort_if($locked->creditPayments()->exists(), 409, 'A Credit Order with recorded payments cannot be voided because payment reversal is not available.');
        Station::query()->sharedLock()->findOrFail($locked->station_id);

        return $locked;
    }

    private function reverseItem(Order $order, OrderItem $item, int $quantityCents, User $actor, string $reason): OrderItemVoid
    {
        $stationItem = StationItem::query()->where('station_id', $order->station_id)->where('item_id', $item->item_id)->lockForUpdate()->firstOrFail();
        $priceCents = $this->cents($item->unit_price);
        $amountCents = intdiv(($priceCents * $quantityCents) + 50, 100);
        $void = OrderItemVoid::query()->create([
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'quantity' => $this->format($quantityCents),
            'amount' => $this->format($amountCents),
            'reason' => $reason,
            'voided_by_id' => $actor->id,
            'voided_at' => now(),
        ]);
        $stationItem->update(['quantity' => $this->format($this->cents($stationItem->quantity) + $quantityCents)]);
        InventoryMovement::query()->create([
            'station_item_id' => $stationItem->id,
            'item_id' => $item->item_id,
            'order_item_id' => $item->id,
            'quantity_change' => $this->format($quantityCents),
            'type' => 'VOID',
            'reference_type' => 'order_item_void',
            'reference_id' => $void->id,
            'actor_id' => $actor->id,
            'notes' => $reason,
        ]);

        return $void;
    }

    private function auditState(Order $order): array
    {
        $remaining = $order->status === 'VOIDED' ? '0.00' : $order->itemVoids()
            ->pluck('amount')->reduce(fn (string $net, $amount) => bcsub($net, (string) $amount, 2), $order->total_amount);

        return ['status' => $order->status, 'total_amount' => bccomp($remaining, '0.00', 2) < 0 ? '0.00' : $remaining];
    }

    /** @param list<OrderItemVoid> $reversals */
    private function auditVoid(Order $order, array $before, array $reversals, string $reason): void
    {
        $after = $this->auditState($order);
        $after['amount'] = bcsub($before['total_amount'], $after['total_amount'], 2);
        $after['restored_quantity'] = array_reduce($reversals,
            fn (string $quantity, OrderItemVoid $void) => bcadd($quantity, $void->quantity, 2), '0.00');
        $first = $reversals[0] ?? null;
        $metadata = ['cashier_id' => $order->cashier_id, 'reason_recorded' => filled($reason)];
        if ($first) {
            $metadata['first_void_id'] = $first->id;
        }
        app(AuditLogService::class)->record(
            AuditModule::OrTransactions, $order->status === 'VOIDED' ? AuditAction::Voided : AuditAction::PartiallyVoided,
            $order->station, AuditEntity::Order, $order->id, app(AuditLogService::class)->historicalReference($order->or_number),
            oldValues: $before, newValues: $after, metadata: $metadata,
            eventKey: $first ? 'void:item:'.$first->id : 'void:order:'.$order->id,
        );
    }

    private function remainingQuantityCents(OrderItem $item): int
    {
        return $this->cents($item->quantity) - $this->cents((string) $item->voids()->sum('quantity'));
    }

    private function load(Order $order): Order
    {
        return $order->fresh()->load(['station', 'cashier', 'customer', 'voidedBy', 'orderItems.voids.voidedBy'])->loadSum('itemVoids', 'amount');
    }

    private function cents(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    private function format(int $value): string
    {
        return intdiv($value, 100).'.'.str_pad((string) ($value % 100), 2, '0', STR_PAD_LEFT);
    }
}
