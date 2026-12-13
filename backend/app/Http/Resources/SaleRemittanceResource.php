<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SaleRemittanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $remaining = bcadd((string) $this->remittable_cash_amount, '0', 2);
        $status = match (true) {
            $this->remitted_at !== null => 'remitted',
            $this->cash_payout_pending > 0 => 'payout_pending',
            $this->confirmed_cash_payout > 0 && bccomp($remaining, '0', 2) <= 0 => 'nothing_to_remit',
            default => 'not_remitted',
        };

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
            'totalAmount' => $remaining,
            'originalEligibleCash' => $this->netAmount(),
            'confirmedCashPayout' => bcadd((string) $this->confirmed_cash_payout, '0', 2),
            'heldCash' => $status === 'payout_pending' ? $remaining : '0.00',
            'eligibleToRemit' => $status === 'not_remitted' ? $remaining : '0.00',
            'status' => $status,
            'remittedAt' => $this->remitted_at?->toISOString(),
            'remittedBy' => $this->remittedBy ? ['id' => $this->remittedBy->id, 'name' => $this->remittedBy->name] : null,
        ];
    }
}
