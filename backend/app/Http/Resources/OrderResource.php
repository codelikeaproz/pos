<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'orderNumber' => $this->order_number,
            'orNumber' => $this->or_number,
            'orderedAt' => $this->ordered_at->toISOString(),
            'station' => ['id' => $this->station->id, 'name' => $this->station->name],
            'cashier' => ['id' => $this->cashier->id, 'name' => $this->cashier->name],
            'customer' => $this->customer ? ['id' => $this->customer->id, 'name' => $this->customer->display_name, 'address' => $this->customer->address] : null,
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
            'voidAmount' => $this->voidAmount(),
            'netAmount' => $this->netAmount(),
            'items' => $this->orderItems->map(fn ($item) => [
                'itemId' => $item->item_id,
                'itemCode' => $item->item_code,
                'itemName' => $item->item_name,
                'unit' => $item->unit,
                'quantity' => $item->quantity,
                'unitPrice' => $item->unit_price,
                'subtotal' => $item->subtotal,
                'orderItemId' => $item->id,
                'voidedQuantity' => '0.00',
                'remainingQuantity' => $item->quantity,
            ]),
        ];
    }
}
