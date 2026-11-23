<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

class AccountingDashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $paid = '(SELECT COALESCE(SUM(amount), 0) FROM credit_payments WHERE credit_payments.order_id = orders.id)';
        $effective = Order::effectiveAmountSql();
        $credit = Order::query()->where('payment_method', 'credit');
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $startToday = $today->utc();
        $endToday = $today->addDay()->utc();
        $startMonth = $today->startOfMonth()->utc();

        return response()->json(['summary' => [
            'totalCreditSales' => $this->money((clone $credit)->where('transaction_type', 'SALE')->selectRaw("COALESCE(SUM({$effective}), 0) AS amount")->value('amount')),
            'unpaidCredit' => $this->money((clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$paid} = 0")->selectRaw("COALESCE(SUM({$effective} - {$paid}), 0) AS amount")->value('amount')),
            'partiallyPaidCredit' => $this->money((clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$paid} > 0 AND {$paid} < {$effective}")->selectRaw("COALESCE(SUM({$effective} - {$paid}), 0) AS amount")->value('amount')),
            'paidCredit' => (clone $credit)->where('status', '!=', 'VOIDED')->whereRaw("{$paid} >= {$effective}")->count(),
            'collectionsToday' => $this->money(CreditPayment::query()->where('paid_at', '>=', $startToday)->where('paid_at', '<', $endToday)->sum('amount')),
            'collectionsThisMonth' => $this->money(CreditPayment::query()->where('paid_at', '>=', $startMonth)->where('paid_at', '<', $endToday)->sum('amount')),
            'miscCollectionsToday' => $this->money(Order::query()->where('transaction_type', 'MISC')->where('ordered_at', '>=', $startToday)->where('ordered_at', '<', $endToday)->selectRaw('COALESCE(SUM('.Order::effectiveAmountSql().'), 0) AS amount')->value('amount')),
            'miscCollectionsThisMonth' => $this->money(Order::query()->where('transaction_type', 'MISC')->where('ordered_at', '>=', $startMonth)->where('ordered_at', '<', $endToday)->selectRaw('COALESCE(SUM('.Order::effectiveAmountSql().'), 0) AS amount')->value('amount')),
            'totalCustomers' => Customer::query()->where('is_active', true)->count(),
            'customersWithOutstandingBalance' => Customer::query()->whereHas('orders', fn ($query) => $query->where('payment_method', 'credit')->where('status', '!=', 'VOIDED')->whereRaw("{$effective} > {$paid}"))->count(),
        ]]);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
