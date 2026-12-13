<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\RefundPayout;
use App\Models\User;
use DomainException;
use InvalidArgumentException;

class RefundEligibilityService
{
    public function __construct(private StationAccessService $stationAccess) {}

    /**
     * Internal review only. Monetary values are integer cents and quantities are integer hundredths.
     */
    public function evaluate(User $actor, int $orderId): array
    {
        abort_unless($actor->is_active && in_array($actor->role, [UserRole::Admin, UserRole::Manager, UserRole::Accounting], true), 403);
        $order = $this->stationAccess->apply(Order::query(), $actor)->find($orderId);
        abort_unless($order, 404);

        $result = [
            'order_id' => $order->id,
            'or_number' => $order->or_number,
            'ordered_at' => $order->ordered_at,
            'station_id' => $order->station_id,
            'payment_method' => $order->payment_method,
            'transaction_type' => $order->transaction_type,
            'misc_reference_number' => $order->misc_reference_number,
            'order_status' => $order->status,
            'refund_status' => 'NOT_REFUNDED',
            'technical_eligible' => false,
            'original_net_cents' => self::hundredths($order->total_amount),
            'voided_cents' => 0,
            'previous_refunds_cents' => 0,
            'remaining_cents' => 0,
            'credit_payments_cents' => 0,
            'receivable_reductions_cents' => 0,
            'outstanding_cents' => 0,
            'retained_payments_cents' => 0,
            'confirmed_payout_cents' => 0,
            'pending_payout_cents' => 0,
            'policy_blocks' => ['processing_disabled'],
            'lines' => [],
        ];

        if ($order->status === 'VOIDED') {
            $result['voided_cents'] = $result['original_net_cents'];

            return $result;
        }

        if ($order->transaction_type === 'MISC') {
            $result['policy_blocks'][] = 'misc_policy';
        }

        if (! in_array($order->transaction_type, ['SALE', 'MISC'], true) || ! in_array($order->status, ['COMPLETED', 'PARTIALLY_VOIDED'], true)
            || ! in_array($order->payment_method, ['cash', 'credit'], true)) {
            return $result;
        }

        $order->load(['orderItems.voids', 'orderItems.refundItems', 'itemVoids', 'refunds.refundItems', 'refunds.payout']);
        $discount = self::hundredths($order->discount_amount);
        $subtotal = self::hundredths($order->subtotal_amount);
        $voidedCents = $order->itemVoids->sum(fn ($void) => self::hundredths($void->amount));
        $this->reconcile($order->orderItems->isNotEmpty()
            && $subtotal - $discount === $result['original_net_cents']
            && $order->orderItems->sum(fn ($item) => self::hundredths($item->subtotal)) === $subtotal
            && ($order->status === 'PARTIALLY_VOIDED' ? $discount === 0 && $order->itemVoids->isNotEmpty() : $order->itemVoids->isEmpty()));

        $lines = [];
        $lineVoidIds = [];
        foreach ($order->orderItems as $item) {
            $originalQuantity = self::hundredths($item->quantity);
            foreach ($item->voids as $void) {
                $this->reconcile($void->order_id === $order->id && self::hundredths($void->quantity) > 0);
                $lineVoidIds[] = $void->id;
            }
            $quantity = $originalQuantity - $item->voids->sum(fn ($void) => self::hundredths($void->quantity));
            $gross = self::hundredths($item->subtotal) - $item->voids->sum(fn ($void) => self::hundredths($void->amount));
            $this->reconcile($originalQuantity > 0 && $quantity >= 0 && $gross >= 0 && ($quantity > 0 || $gross === 0));

            $lines[$item->id] = [
                'item_code' => $item->item_code,
                'item_name' => $item->item_name,
                'unit' => $item->unit,
                'historical_unit_price_cents' => self::hundredths($item->unit_price),
                'original_quantity' => $originalQuantity,
                'eligible_quantity' => $quantity,
                'gross_cents' => $gross,
            ];
        }
        $this->reconcile($order->itemVoids->pluck('id')->sort()->values()->all() === collect($lineVoidIds)->sort()->values()->all());
        $discounts = $this->allocateDiscount(array_map(fn ($line) => $line['gross_cents'], $lines), $discount);

        $refundIds = $order->refunds->modelKeys();
        $refundedCents = 0;
        $cashObligations = 0;
        $confirmedCash = 0;
        $receivableReductions = 0;
        foreach ($order->refunds as $refund) {
            $amount = self::hundredths($refund->refund_amount);
            $cash = self::hundredths($refund->cash_refund_amount);
            $receivable = self::hundredths($refund->receivable_adjustment_amount);
            $this->reconcile($refund->station_id === $order->station_id
                && $refund->refundItems->isNotEmpty()
                && $refund->refundItems->every(fn ($line) => isset($lines[$line->order_item_id]))
                && $refund->refundItems->sum(fn ($line) => self::hundredths($line->refund_amount)) === $amount
                && $receivable + $cash === $amount
                && ($order->payment_method === 'credit' || $receivable === 0));
            $refundedCents += $amount;
            $cashObligations += $cash;
            $receivableReductions += $receivable;
            if ($refund->payout !== null) {
                $this->reconcile($cash > 0 && match ($refund->payout->funding_source) {
                    RefundPayout::UNREMITTED_CASH => $order->payment_method === 'cash',
                    RefundPayout::ACCOUNTING_REFUND_FUNDS => $order->payment_method === 'credit' || $order->remitted_at !== null,
                    default => false,
                });
                if ($refund->payout->paid_at !== null) {
                    $confirmedCash += $cash;
                }
            }
        }

        foreach ($order->orderItems as $item) {
            $line = $lines[$item->id];
            $line['discount_cents'] = $discounts[$item->id];
            $line['net_cents'] = $line['gross_cents'] - $line['discount_cents'];
            $this->reconcile($item->refundItems->every(fn ($refundItem) => in_array($refundItem->refund_id, $refundIds, true)));
            $refundedQuantity = $item->refundItems->sum(fn ($refundItem) => self::hundredths($refundItem->refunded_quantity));
            $refundedNet = $item->refundItems->sum(fn ($refundItem) => self::hundredths($refundItem->refund_amount));
            $refundedDiscount = $item->refundItems->sum(fn ($refundItem) => self::hundredths($refundItem->allocated_discount_amount));
            $this->reconcile($refundedQuantity <= $line['eligible_quantity']
                && $refundedNet === self::proportion($line['net_cents'], $refundedQuantity, $line['eligible_quantity'])
                && $refundedDiscount === self::proportion($line['discount_cents'], $refundedQuantity, $line['eligible_quantity']));
            $line['remaining_quantity'] = $line['eligible_quantity'] - $refundedQuantity;
            $line['remaining_cents'] = $line['net_cents'] - $refundedNet;
            $lines[$item->id] = $line;
        }

        $remaining = array_sum(array_column($lines, 'remaining_cents'));
        $paid = $order->payment_method === 'credit'
            ? $order->creditPayments->sum(fn ($payment) => self::hundredths($payment->amount)) : 0;
        $eligibleNet = $result['original_net_cents'] - $voidedCents;
        $pendingCash = $cashObligations - $confirmedCash;
        $outstanding = 0;
        $retained = 0;
        $this->reconcile($remaining === $eligibleNet - $refundedCents && $pendingCash >= 0);
        if ($order->payment_method === 'credit') {
            $outstanding = $eligibleNet - $paid - $receivableReductions;
            $retained = $paid - $confirmedCash;
            $this->reconcile($outstanding >= 0 && $cashObligations <= $paid
                && $remaining === $outstanding + $retained - $pendingCash);
        } else {
            $this->reconcile(! $order->creditPayments()->exists());
        }

        $hasRemainingQuantity = array_sum(array_column($lines, 'remaining_quantity')) > 0;
        $result['technical_eligible'] = $hasRemainingQuantity;
        $result['refund_status'] = match (true) {
            $refundIds === [] => 'NOT_REFUNDED',
            $hasRemainingQuantity => 'PARTIALLY_REFUNDED',
            default => 'FULLY_REFUNDED',
        };
        $result['voided_cents'] = $voidedCents;
        $result['previous_refunds_cents'] = $refundedCents;
        $result['remaining_cents'] = $remaining;
        $result['credit_payments_cents'] = $paid;
        $result['receivable_reductions_cents'] = $receivableReductions;
        $result['outstanding_cents'] = $outstanding;
        $result['retained_payments_cents'] = $retained;
        $result['confirmed_payout_cents'] = $confirmedCash;
        $result['pending_payout_cents'] = $pendingCash;
        $result['lines'] = $lines;

        if ($order->remitted_at && $order->payment_method === 'cash') {
            $result['policy_blocks'][] = 'remitted_cash_policy';
        }
        if ($order->payment_method === 'credit' && $paid > $cashObligations) {
            $result['policy_blocks'][] = 'collected_credit_payout_policy';
        }
        if ($discount > 0) {
            $result['policy_blocks'][] = 'senior_discount_allocation_policy';
        }
        if ($order->itemVoids->isNotEmpty()) {
            $result['policy_blocks'][] = 'partial_void_policy';
        }

        return $result;
    }

    /** The quantity argument is a fixed decimal string, e.g. "1.25". */
    public function previewLine(array $line, string $quantity): array
    {
        $units = self::hundredths($quantity);
        if ($units <= 0 || $units > $line['remaining_quantity']) {
            throw new InvalidArgumentException('Refund quantity must be positive and within the remaining quantity.');
        }

        $eligible = $line['eligible_quantity'];
        $alreadyRefunded = $eligible - $line['remaining_quantity'];
        $net = self::proportion($line['net_cents'], $alreadyRefunded + $units, $eligible)
            - self::proportion($line['net_cents'], $alreadyRefunded, $eligible);
        $discount = self::proportion($line['discount_cents'], $alreadyRefunded + $units, $eligible)
            - self::proportion($line['discount_cents'], $alreadyRefunded, $eligible);

        return ['gross_cents' => $net + $discount, 'discount_cents' => $discount, 'net_cents' => $net];
    }

    private function allocateDiscount(array $grossAmounts, int $discount): array
    {
        $total = array_sum($grossAmounts);
        $this->reconcile($discount <= $total);
        $shares = array_fill_keys(array_keys($grossAmounts), 0);
        if ($discount === 0) {
            return $shares;
        }

        $remainders = [];
        foreach ($grossAmounts as $id => $gross) {
            $product = bcmul((string) $discount, (string) $gross, 0);
            $shares[$id] = (int) bcdiv($product, (string) $total, 0);
            $remainders[$id] = (int) bcmod($product, (string) $total, 0);
        }
        uksort($remainders, fn ($left, $right) => ($remainders[$right] <=> $remainders[$left]) ?: ($left <=> $right));
        foreach (array_slice(array_keys($remainders), 0, $discount - array_sum($shares)) as $id) {
            $shares[$id]++;
        }

        return $shares;
    }

    private static function proportion(int $amount, int $units, int $totalUnits): int
    {
        return $units === 0 ? 0 : (int) bcdiv(bcmul((string) $amount, (string) $units, 0), (string) $totalUnits, 0);
    }

    private static function hundredths(string $value): int
    {
        if (preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value) !== 1) {
            throw new InvalidArgumentException('Expected a nonnegative decimal with at most two decimal places.');
        }

        return (int) bcmul($value, '100', 0);
    }

    private function reconcile(bool $consistent): void
    {
        if (! $consistent) {
            throw new DomainException('Historical Order amounts or adjustment quantities do not reconcile.');
        }
    }
}
