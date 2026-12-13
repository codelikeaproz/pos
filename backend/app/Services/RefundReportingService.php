<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Refund;
use App\Models\RefundPayout;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RefundReportingService
{
    public static function snapshot(Closure $read): mixed
    {
        $connection = DB::connection();
        if ($connection->transactionLevel() === 0 && in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            $connection->statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        }

        return $connection->transaction($read);
    }

    public static function period(string $from, string $to, ?int $stationId = null, ?Builder $orders = null): Builder
    {
        return self::scope($stationId, $orders)
            ->where('refunds.refunded_at', '>=', $from)->where('refunds.refunded_at', '<', $to);
    }

    public static function summary(Builder $refunds, ?string $asOf = null): array
    {
        $confirmed = 'refund_payouts.paid_at IS NOT NULL'.($asOf === null ? '' : ' AND refund_payouts.paid_at < ?');
        $totals = (clone $refunds)->leftJoin('refund_payouts', 'refund_payouts.refund_id', '=', 'refunds.id')
            ->toBase()->selectRaw("
                COUNT(*) AS refund_count,
                COALESCE(SUM(ROUND(refunds.refund_amount * 100)), 0) AS economic,
                COALESCE(SUM(ROUND(refunds.receivable_adjustment_amount * 100)), 0) AS debt_reduction,
                COALESCE(SUM(ROUND(refunds.cash_refund_amount * 100)), 0) AS cash_obligation,
                COALESCE(SUM(CASE WHEN {$confirmed} THEN ROUND(refunds.cash_refund_amount * 100) ELSE 0 END), 0) AS confirmed,
                COALESCE(SUM(CASE WHEN {$confirmed} THEN 0 ELSE ROUND(refunds.cash_refund_amount * 100) END), 0) AS pending
            ", $asOf === null ? [] : [$asOf, $asOf])->first();

        return array_map('intval', (array) $totals);
    }

    public static function pending(?int $stationId): Builder
    {
        return self::scope($stationId)->where('cash_refund_amount', '>', 0)
            ->whereDoesntHave('payout', fn ($query) => $query->whereNotNull('paid_at'));
    }

    public static function remittanceState(?int $stationId): array
    {
        $orders = DB::table('orders')->whereNull('remitted_at')->where('payment_method', 'cash')->where('status', '!=', 'VOIDED')
            ->when($stationId !== null, fn ($query) => $query->where('station_id', $stationId));
        $remaining = 'ROUND('.Order::remittableCashSql().' * 100)';
        $held = (clone $orders)->whereRaw(Order::pendingPayoutSql().' > 0')->whereRaw($remaining.' > 0')
            ->selectRaw("COUNT(*) AS order_count, COALESCE(SUM({$remaining}), 0) AS held_cents")
            ->selectRaw('COALESCE(SUM('.Order::pendingUnremittedCashAmountSql().'), 0) AS payout_cents')->first();
        $confirmed = $orders->selectRaw('COALESCE(SUM(ROUND('.Order::confirmedCashPayoutSql().' * 100)), 0) AS cents')->value('cents');

        return [
            'cashHeldForPayout' => self::money((int) $held->held_cents),
            'unremittedCashPayouts' => self::money((int) $confirmed),
            'heldCashOrderCount' => (int) $held->order_count,
            'pendingHeldCashPayout' => self::money((int) $held->payout_cents),
        ];
    }

    public static function confirmedPayouts(string $from, string $to, ?int $stationId = null, ?Builder $orders = null): array
    {
        $amounts = self::scope($stationId, $orders)
            ->join('orders as original_order', 'original_order.id', '=', 'refunds.order_id')
            ->join('refund_payouts', 'refund_payouts.refund_id', '=', 'refunds.id')
            ->where('refund_payouts.paid_at', '>=', $from)->where('refund_payouts.paid_at', '<', $to)
            ->toBase()->selectRaw('
                COALESCE(SUM(CASE WHEN original_order.payment_method = ? AND refund_payouts.funding_source = ?
                    THEN ROUND(refunds.cash_refund_amount * 100) ELSE 0 END), 0) AS credit,
                COALESCE(SUM(CASE WHEN original_order.payment_method = ? AND refund_payouts.funding_source = ?
                    THEN ROUND(refunds.cash_refund_amount * 100) ELSE 0 END), 0) AS remitted_cash,
                COALESCE(SUM(CASE WHEN original_order.payment_method = ? AND refund_payouts.funding_source = ?
                    THEN ROUND(refunds.cash_refund_amount * 100) ELSE 0 END), 0) AS unremitted_cash
            ', ['credit', RefundPayout::ACCOUNTING_REFUND_FUNDS, 'cash', RefundPayout::ACCOUNTING_REFUND_FUNDS, 'cash', RefundPayout::UNREMITTED_CASH])->first();

        return array_map('intval', (array) $amounts);
    }

    public static function scope(?int $stationId = null, ?Builder $orders = null): Builder
    {
        return Refund::query()
            ->whereHas('order', fn ($order) => $order->whereColumn('orders.station_id', 'refunds.station_id'))
            ->when($stationId !== null, fn ($query) => $query->where('refunds.station_id', $stationId))
            ->when($orders !== null, fn ($query) => $query->whereIn('refunds.order_id', (clone $orders)->select('orders.id')));
    }

    public static function money(int $cents): string
    {
        return bcdiv((string) $cents, '100', 2);
    }
}
