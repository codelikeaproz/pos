<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderHistoryResource extends JsonResource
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
            'customer' => $this->customer ? ['id' => $this->customer->id, 'name' => $this->customer->display_name] : null,
            'paymentMethod' => $this->payment_method,
            'transactionType' => $this->transaction_type,
            'miscReferenceNumber' => $this->misc_reference_number,
            'miscPayerName' => $this->misc_payer_name,
            'miscDescription' => $this->misc_description,
            'status' => $this->status,
            'discountAmount' => $this->discount_amount,
            'totalAmount' => $this->total_amount,
            'voidAmount' => $this->voidAmount(),
            'netAmount' => $this->netAmount(),
            'remittedAt' => $this->remitted_at?->toISOString(),
        ];
    }
}
