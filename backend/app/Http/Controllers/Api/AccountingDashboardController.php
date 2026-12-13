<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\Order;
use App\Services\RefundReportingService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountingDashboardController extends Controller
{
    public function index(Request $request, StationAccessService $stationAccess): JsonResponse
    {
        return RefundReportingService::snapshot(fn () => $this->dashboard($request, $stationAccess));
    }

    private function dashboard(Request $request, StationAccessService $stationAccess): JsonResponse
    {
        $paid = '(SELECT COALESCE(SUM(amount), 0) FROM credit_payments WHERE credit_payments.order_id = orders.id)';
        $effective = Order::effectiveAmountSql();
        $creditCharge = Order::creditChargeSql();
        $stationId = $stationAccess->stationId($request->user());
        $orders = Order::query()->when($stationId !== null, fn ($query) => $query->where('station_id', $stationId));
        $credit = (clone $orders)->where('payment_method', 'credit');
        $misc = (clone $orders)->where('transaction_type', 'MISC');
        $payments = CreditPayment::query()->when($stationId !== null, fn ($query) => $query->whereHas('order', fn ($order) => $order->where('station_id', $stationId)));
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $startToday = $today->utc();
        $endToday = $today->addDay()->utc();
        $startMonth = $today->startOfMonth()->utc();

        $remainingCents = "ROUND(({$creditCharge} - {$paid}) * 100)";
        $receivables = (clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$remainingCents} > 0")
            ->selectRaw("COALESCE(SUM({$remainingCents}), 0) AS cents, COUNT(DISTINCT customer_id) AS customers")
            ->toBase()->first();
        $collections = $payments->where('paid_at', '>=', $startMonth)->where('paid_at', '<', $endToday)
            ->selectRaw('COALESCE(SUM(CASE WHEN paid_at >= ? THEN ROUND(amount * 100) ELSE 0 END), 0) AS today_cents, COALESCE(SUM(ROUND(amount * 100)), 0) AS month_cents', [$startToday])
            ->toBase()->first();
        $unremittedCents = (clone $orders)->pendingCashRemittance()
            ->selectRaw('COALESCE(SUM(ROUND('.Order::remittableCashSql().' * 100)), 0) AS cents')->value('cents');
        $todayPayouts = RefundReportingService::confirmedPayouts($startToday->toDateTimeString(), $endToday->toDateTimeString(), $stationId);
        $monthPayouts = RefundReportingService::confirmedPayouts($startMonth->toDateTimeString(), $endToday->toDateTimeString(), $stationId);
        $monthObligations = RefundReportingService::summary(RefundReportingService::period($startMonth->toDateTimeString(), $endToday->toDateTimeString(), $stationId));
        $pendingRefunds = RefundReportingService::pending($stationId);
        $pending = RefundReportingService::summary($pendingRefunds);
        $pendingCash = RefundReportingService::summary($pendingRefunds->whereHas('order', fn ($order) => $order->where('payment_method', 'cash')));

        return response()->json(['summary' => [
            'outstandingReceivables' => bcdiv((string) $receivables->cents, '100', 2),
            'unremittedCashSales' => bcdiv((string) $unremittedCents, '100', 2),
            'totalCreditSales' => $this->money((clone $credit)->where('transaction_type', 'SALE')->selectRaw("COALESCE(SUM({$effective}), 0) AS amount")->value('amount')),
            'unpaidCredit' => $this->money((clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$paid} = 0")->selectRaw("COALESCE(SUM({$creditCharge} - {$paid}), 0) AS amount")->value('amount')),
            'partiallyPaidCredit' => $this->money((clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$paid} > 0 AND {$paid} < {$creditCharge}")->selectRaw("COALESCE(SUM({$creditCharge} - {$paid}), 0) AS amount")->value('amount')),
            'paidCredit' => (clone $credit)->where('status', '!=', 'VOIDED')
                ->whereRaw("ROUND({$paid} * 100) >= ROUND({$creditCharge} * 100)")
                ->whereRaw('(ROUND('.$creditCharge.' * 100) > 0 OR '.Order::receivableAdjustmentSql().' = 0)')->count(),
            'collectionsToday' => bcdiv((string) $collections->today_cents, '100', 2),
            'collectionsThisMonth' => bcdiv((string) $collections->month_cents, '100', 2),
            'netCollectionsToday' => RefundReportingService::money((int) $collections->today_cents - $todayPayouts['credit']),
            'netCollectionsThisMonth' => RefundReportingService::money((int) $collections->month_cents - $monthPayouts['credit']),
            'creditPayoutsToday' => RefundReportingService::money($todayPayouts['credit']),
            'creditPayoutsThisMonth' => RefundReportingService::money($monthPayouts['credit']),
            'remittedCashPayoutsThisMonth' => RefundReportingService::money($monthPayouts['remitted_cash']),
            'unremittedCashPayoutsThisMonth' => RefundReportingService::money($monthPayouts['unremitted_cash']),
            'cashRefundsThisMonth' => RefundReportingService::money($monthPayouts['unremitted_cash'] + $monthPayouts['remitted_cash']),
            'cashObligationsThisMonth' => RefundReportingService::money($monthObligations['cash_obligation']),
            'pendingPayoutAmount' => RefundReportingService::money($pending['pending']),
            'pendingPayoutCount' => $pending['refund_count'],
            'pendingCashRefundAmount' => RefundReportingService::money($pendingCash['pending']),
            'pendingCashRefundCount' => $pendingCash['refund_count'],
            ...RefundReportingService::remittanceState($stationId),
            'miscCollectionsToday' => $this->money((clone $misc)->where('ordered_at', '>=', $startToday)->where('ordered_at', '<', $endToday)->selectRaw('COALESCE(SUM('.Order::effectiveAmountSql().'), 0) AS amount')->value('amount')),
            'miscCollectionsThisMonth' => $this->money((clone $misc)->where('ordered_at', '>=', $startMonth)->where('ordered_at', '<', $endToday)->selectRaw('COALESCE(SUM('.Order::effectiveAmountSql().'), 0) AS amount')->value('amount')),
            'totalCustomers' => Customer::query()->where('is_active', true)->count(),
            'customersWithOutstandingBalance' => (int) $receivables->customers,
        ]]);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
