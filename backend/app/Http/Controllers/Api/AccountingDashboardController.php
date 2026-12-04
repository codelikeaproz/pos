<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\Order;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountingDashboardController extends Controller
{
    public function index(Request $request, StationAccessService $stationAccess): JsonResponse
    {
        $paid = '(SELECT COALESCE(SUM(amount), 0) FROM credit_payments WHERE credit_payments.order_id = orders.id)';
        $effective = Order::effectiveAmountSql();
        $stationId = $stationAccess->stationId($request->user());
        $orders = Order::query()->when($stationId !== null, fn ($query) => $query->where('station_id', $stationId));
        $credit = (clone $orders)->where('payment_method', 'credit');
        $misc = (clone $orders)->where('transaction_type', 'MISC');
        $payments = CreditPayment::query()->when($stationId !== null, fn ($query) => $query->whereHas('order', fn ($order) => $order->where('station_id', $stationId)));
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $startToday = $today->utc();
        $endToday = $today->addDay()->utc();
        $startMonth = $today->startOfMonth()->utc();

        return response()->json(['summary' => [
            'totalCreditSales' => $this->money((clone $credit)->where('transaction_type', 'SALE')->selectRaw("COALESCE(SUM({$effective}), 0) AS amount")->value('amount')),
            'unpaidCredit' => $this->money((clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$paid} = 0")->selectRaw("COALESCE(SUM({$effective} - {$paid}), 0) AS amount")->value('amount')),
            'partiallyPaidCredit' => $this->money((clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$paid} > 0 AND {$paid} < {$effective}")->selectRaw("COALESCE(SUM({$effective} - {$paid}), 0) AS amount")->value('amount')),
            'paidCredit' => (clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$paid} >= {$effective}")->count(),
            'collectionsToday' => $this->money((clone $payments)->where('paid_at', '>=', $startToday)->where('paid_at', '<', $endToday)->sum('amount')),
            'collectionsThisMonth' => $this->money((clone $payments)->where('paid_at', '>=', $startMonth)->where('paid_at', '<', $endToday)->sum('amount')),
            'miscCollectionsToday' => $this->money((clone $misc)->where('ordered_at', '>=', $startToday)->where('ordered_at', '<', $endToday)->selectRaw('COALESCE(SUM('.Order::effectiveAmountSql().'), 0) AS amount')->value('amount')),
            'miscCollectionsThisMonth' => $this->money((clone $misc)->where('ordered_at', '>=', $startMonth)->where('ordered_at', '<', $endToday)->selectRaw('COALESCE(SUM('.Order::effectiveAmountSql().'), 0) AS amount')->value('amount')),
            'totalCustomers' => Customer::query()->where('is_active', true)->count(),
            'customersWithOutstandingBalance' => Customer::query()->whereHas('orders', fn ($query) => $query
                ->when($stationId !== null, fn ($order) => $order->where('station_id', $stationId))
                ->where('payment_method', 'credit')->where('status', '!=', 'VOIDED')->whereRaw("{$effective} > {$paid}"))->count(),
        ]]);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
