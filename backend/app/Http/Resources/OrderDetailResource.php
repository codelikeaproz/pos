<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $refundAmount = bcadd((string) $this->refunds()->sum('refund_amount'), '0', 2);
        $hasRefunds = bccomp($refundAmount, '0', 2) > 0;
        $netAmount = $this->netAmount();
        $remainingRefundQuantity = $hasRefunds && $this->orderItems()->whereRaw(
            'ROUND(quantity * 100) > ROUND((SELECT COALESCE(SUM(quantity), 0) FROM order_item_voids WHERE order_item_id = order_items.id) * 100)
                + ROUND((SELECT COALESCE(SUM(refunded_quantity), 0) FROM refund_items WHERE order_item_id = order_items.id) * 100)'
        )->exists();

        return [
            'id' => $this->id,
            'orderNumber' => $this->order_number,
            'orNumber' => $this->or_number,
            'orderedAt' => $this->ordered_at->toISOString(),
            'station' => ['id' => $this->station->id, 'name' => $this->station->name],
            'cashier' => ['id' => $this->cashier->id, 'name' => $this->cashier->name],
            'customer' => $this->customer ? ['id' => $this->customer->id, 'name' => $this->customer->display_name] : null,
            'paymentMethod' => $this->payment_method,
            'transactionType' => $this->transaction_type,
            'miscReferenceNumber' => $this->misc_reference_number,
            'miscPayerName' => $this->misc_payer_name,
            'miscDescription' => $this->misc_description,
            'status' => $this->status,
            'customerCount' => $this->customer_count,
            'seniorCount' => $this->senior_count,
            'seniorName' => $this->senior_name,
            'seniorIdNumber' => $this->senior_id_number,
            'subtotalAmount' => $this->subtotal_amount,
            'discountAmount' => $this->discount_amount,
            'taxStatusSnapshot' => $this->tax_status_snapshot,
            'vatRateSnapshot' => $this->vat_rate_snapshot,
            'vatExemptSales' => $this->vat_exempt_sales,
            'totalAmount' => $this->total_amount,
            'cashReceived' => $this->cash_received,
            'changeAmount' => $this->change_amount,
            'remittedAt' => $this->remitted_at?->toISOString(),
            'voidedAt' => $this->voided_at?->toISOString(),
            'voidedBy' => $this->voidedBy ? ['id' => $this->voidedBy->id, 'name' => $this->voidedBy->name] : null,
            'voidReason' => $this->void_reason,
            'voidAmount' => $this->voidAmount(),
            'hasRefunds' => $hasRefunds,
            'refundStatus' => ! $hasRefunds ? 'NOT_REFUNDED' : ($remainingRefundQuantity ? 'PARTIALLY_REFUNDED' : 'FULLY_REFUNDED'),
            'netAmount' => $netAmount,
            'refundAmount' => $refundAmount,
            'remainingEconomicAmount' => bcsub($netAmount, $refundAmount, 2),
            'items' => $this->orderItems->map(fn ($item) => [
                'orderItemId' => $item->id,
                'itemId' => $item->item_id,
                'itemCode' => $item->item_code,
                'itemName' => $item->item_name,
                'unit' => $item->unit,
                'quantity' => $item->quantity,
                'unitPrice' => $item->unit_price,
                'subtotal' => $item->subtotal,
                'voidedQuantity' => number_format((float) $item->voids->sum('quantity'), 2, '.', ''),
                'remainingQuantity' => number_format(max((float) $item->quantity - (float) $item->voids->sum('quantity'), 0), 2, '.', ''),
                'voids' => $item->voids->sortByDesc('voided_at')->values()->map(fn ($void) => [
                    'id' => $void->id,
                    'quantity' => $void->quantity,
                    'amount' => $void->amount,
                    'reason' => $void->reason,
                    'voidedAt' => $void->voided_at->toISOString(),
                    'voidedBy' => ['id' => $void->voidedBy->id, 'name' => $void->voidedBy->name],
                ]),
            ]),
        ];
    }
}
