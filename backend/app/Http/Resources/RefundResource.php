<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\RefundPayout;
use App\Services\RefundPostingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'refund_number' => $this->refund_number,
            'status' => 'POSTED',
            'or_number' => $this->whenLoaded('order', fn () => $this->order->or_number),
            'order_number' => $this->whenLoaded('order', fn () => $this->order->order_number),
            'ordered_at' => $this->whenLoaded('order', fn () => $this->order->ordered_at),
            'payment_method' => $this->whenLoaded('order', fn () => $this->order->payment_method),
            'cashier_name' => $this->when($this->resource->relationLoaded('order') && $this->order->relationLoaded('cashier'), fn () => $this->order->cashier->name),
            'transaction_type' => $this->whenLoaded('order', fn () => $this->order->transaction_type),
            'misc_reference_number' => $this->whenLoaded('order', fn () => $this->order->misc_reference_number),
            'station_id' => $this->station_id,
            'station_name' => $this->whenLoaded('station', fn () => $this->station->name),
            'processed_by_id' => $this->processed_by_id,
            'processor_role' => $this->processor_role,
            'processor_name' => $this->whenLoaded('processor', fn () => $this->processor->name),
            'scope' => $this->scope,
            'reason' => $this->reason,
            'refunded_at' => $this->refunded_at,
            'refund_amount' => $this->refund_amount,
            'receivable_adjustment_amount' => $this->receivable_adjustment_amount,
            'cash_refund_amount' => $this->cash_refund_amount,
            'gross_amount' => $this->whenLoaded('refundItems', fn () => $this->refundItems->reduce(
                fn (string $amount, $item) => bcadd($amount, $item->gross_refund_amount, 2), '0.00')),
            'discount_amount' => $this->whenLoaded('refundItems', fn () => $this->refundItems->reduce(
                fn (string $amount, $item) => bcadd($amount, $item->allocated_discount_amount, 2), '0.00')),
            'payout' => $this->when($this->resource->relationLoaded('payout'), fn () => $this->payoutDetails($this->payout, $request)),
            'items' => $this->whenLoaded('refundItems', fn () => $this->refundItems->map(
                fn ($item) => $item->only([
                    'order_item_id', 'item_code_snapshot', 'item_name_snapshot', 'unit_snapshot',
                    'refunded_quantity', 'historical_unit_price', 'gross_refund_amount',
                    'allocated_discount_amount', 'refund_amount', 'restock_quantity',
                ]) + [
                    'non_restocked_quantity' => bcsub($item->refunded_quantity, $item->restock_quantity, 2),
                    'inventory_movement_id' => $item->restockMovement?->id,
                ]
            )),
        ];
    }

    private function payoutDetails(?RefundPayout $payout, Request $request): array
    {
        $asOf = $this->resource->getAttribute('report_as_of');
        $confirmed = $payout?->paid_at && ($asOf === null || $payout->paid_at < $asOf);

        return [
            'id' => $payout?->id,
            'status' => $payout ? ($confirmed ? 'PAID_OUT' : 'PENDING_PAYOUT') : ($this->cash_refund_amount === '0.00' ? 'NOT_REQUIRED' : 'UNRECORDED'),
            'pending_amount' => ! $confirmed ? $this->cash_refund_amount : '0.00',
            'confirmed_amount' => $confirmed ? $this->cash_refund_amount : '0.00',
            'funding_source' => $payout?->funding_source,
            'paid_by_id' => $confirmed ? $payout->paid_by_id : null,
            'paid_by_name' => $confirmed ? $payout->paidBy?->name : null,
            'paid_at' => $confirmed ? $payout->paid_at : null,
            'handover_reference' => $confirmed ? $payout->handover_reference : null,
            'can_confirm' => $asOf === null && $payout && ! $payout->paid_at && RefundPostingService::fundingEnabled($payout->funding_source)
                && in_array($request->user()?->role, [UserRole::Admin, UserRole::Manager], true),
        ];
    }
}
