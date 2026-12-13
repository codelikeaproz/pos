<?php

namespace App\Http\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CreditMonitoringResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $orderDay = CarbonImmutable::instance($this->ordered_at)->setTimezone('Asia/Manila')->startOfDay();
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $creditCharge = $this->creditCharge();
        $adjustment = $this->receivableAdjustmentAmount();
        $payments = array_key_exists('credit_payments_sum_amount', $this->getAttributes())
            ? bcadd((string) ($this->credit_payments_sum_amount ?? '0.00'), '0', 2)
            : $this->creditPayments->reduce(fn (string $total, $payment) => bcadd($total, $payment->amount, 2), '0.00');
        $totalPaid = bccomp($payments, $creditCharge, 2) > 0 ? $creditCharge : $payments;
        $outstanding = bcsub($creditCharge, $totalPaid, 2);
        [$cashObligations, $confirmedPayouts] = $this->creditPayoutSummary();
        $status = match (true) {
            $this->status === 'VOIDED' => 'VOIDED',
            $creditCharge === '0.00' && $adjustment !== '0.00' => 'REFUNDED',
            $totalPaid === '0.00' => 'UNPAID',
            $outstanding !== '0.00' => 'PARTIALLY_PAID',
            default => 'PAID',
        };

        return [
            'id' => $this->id,
            'orderNumber' => $this->order_number,
            'orNumber' => $this->or_number,
            'orderedAt' => $this->ordered_at->toIso8601String(),
            'customer' => $this->customer ? ['id' => $this->customer->id, 'name' => $this->customer->display_name, 'employeeNumber' => $this->customer->employee_number] : null,
            'paymentMethod' => $this->payment_method,
            'transactionType' => $this->transaction_type,
            'station' => ['id' => $this->station->id, 'name' => $this->station->name],
            'cashier' => ['id' => $this->cashier->id, 'name' => $this->cashier->name],
            'totalAmount' => $this->total_amount,
            'voidAmount' => $this->voidAmount(),
            'netAmount' => $this->netAmount(),
            'adjustedCreditAmount' => $creditCharge,
            'receivableAdjustmentAmount' => $adjustment,
            'historicalCollections' => $payments,
            'confirmedCashReturned' => $confirmedPayouts,
            'pendingCashPayout' => bcsub($cashObligations, $confirmedPayouts, 2),
            'netRetainedCollections' => bcsub($payments, $confirmedPayouts, 2),
            'remainingEconomicAmount' => bcsub($creditCharge, $cashObligations, 2),
            'totalPaid' => $payments,
            'outstandingBalance' => $outstanding,
            'status' => $status,
            'ageDays' => max(0, (int) $orderDay->diffInDays($today)),
            'payments' => $this->whenLoaded('creditPayments', fn () => $this->creditPayments->sortByDesc('paid_at')->values()->map(fn ($payment) => [
                'id' => $payment->id,
                'paymentNumber' => $payment->payment_number,
                'amount' => $payment->amount,
                'paidAt' => $payment->paid_at->toISOString(),
                'description' => $payment->description,
                'recordedBy' => ['id' => $payment->recordedBy->id, 'name' => $payment->recordedBy->name],
            ])),
        ];
    }
}
