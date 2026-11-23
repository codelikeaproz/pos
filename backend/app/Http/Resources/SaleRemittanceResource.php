<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleRemittanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'orderNumber' => $this->order_number,
            'orNumber' => $this->or_number,
            'orderedAt' => $this->ordered_at->toISOString(),
            'customer' => $this->customer ? ['id' => $this->customer->id, 'name' => $this->customer->display_name] : null,
            'paymentMethod' => $this->payment_method,
            'transactionType' => $this->transaction_type,
            'station' => ['id' => $this->station->id, 'name' => $this->station->name],
            'cashier' => ['id' => $this->cashier->id, 'name' => $this->cashier->name],
            'totalAmount' => $this->netAmount(),
            'status' => $this->remitted_at ? 'remitted' : 'not_remitted',
            'remittedAt' => $this->remitted_at?->toISOString(),
            'remittedBy' => $this->remittedBy ? ['id' => $this->remittedBy->id, 'name' => $this->remittedBy->name] : null,
        ];
    }
}
