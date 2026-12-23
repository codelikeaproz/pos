<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderHistoryResource;
use App\Http\Resources\RefundResource;
use App\Models\Order;
use App\Models\Production;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use App\Services\RefundReportingService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        return RefundReportingService::snapshot(fn () => $this->dashboard($request));
    }

    private function dashboard(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'search' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', 'in:cash,credit'],
            'per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
            'refund_page' => ['nullable', 'integer', 'min:1'],
            'refund_per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
        ]);
        $stationId = $this->stationAccess->stationId($request->user(), isset($filters['station_id']) ? (int) $filters['station_id'] : null);
        $today = CarbonImmutable::now('Asia/Manila');
        $start = $today->startOfDay()->utc()->toDateTimeString();
        $end = $today->addDay()->startOfDay()->utc()->toDateTimeString();
        $isManager = $request->user()->role === UserRole::Manager;
        $stations = $isManager
            ? Station::query()->whereKey($stationId)->get(['id', 'name'])
            : Station::query()->orderBy('name')->get(['id', 'name']);
        $stationOrders = Order::query()->when($stationId, fn ($query) => $query->where('station_id', $stationId));
        $todayOrders = (clone $stationOrders)
            ->where('ordered_at', '>=', $start)->where('ordered_at', '<', $end);
        $effectiveAmount = Order::effectiveAmountSql();
        $netCents = "ROUND(({$effectiveAmount}) * 100)";
        $totals = (clone $todayOrders)->selectRaw("
            COUNT(CASE WHEN status != 'VOIDED' THEN 1 END) AS transactions,
            COALESCE(SUM(CASE WHEN transaction_type = 'SALE' AND payment_method = 'cash' THEN {$netCents} ELSE 0 END), 0) AS cash,
            COALESCE(SUM(CASE WHEN transaction_type = 'SALE' AND payment_method = 'credit' THEN {$netCents} ELSE 0 END), 0) AS credit,
            COALESCE(SUM(CASE WHEN transaction_type = 'MISC' THEN {$netCents} ELSE 0 END), 0) AS misc,
            COALESCE(SUM(CASE WHEN status != 'VOIDED' THEN ROUND(discount_amount * 100) ELSE 0 END), 0) AS senior,
            COALESCE(SUM(ROUND((total_amount - ({$effectiveAmount})) * 100)), 0) AS void_sales
        ")->toBase()->first();
        $todayRefunds = RefundReportingService::period($start, $end, $stationId);
        $refunds = RefundReportingService::summary($todayRefunds);
        $refundPage = $todayRefunds->with(['order.cashier:id,name', 'station:id,name', 'processor:id,name', 'payout.paidBy:id,name'])
            ->orderByDesc('refunds.refunded_at')->orderByDesc('refunds.id')
            ->paginate((int) ($filters['refund_per_page'] ?? 10), ['*'], 'refund_page')->withQueryString();
        $salesBeforeRefunds = (int) $totals->cash + (int) $totals->credit + (int) $totals->misc;
        $unremittedCash = (clone $stationOrders)->pendingCashRemittance()
            ->selectRaw('COALESCE(SUM(ROUND('.Order::remittableCashSql().' * 100)), 0) AS cents')->value('cents');
        $stock = StationItem::query()->join('items', 'items.id', '=', 'station_items.item_id')
            ->when($stationId, fn ($query) => $query->where('station_items.station_id', $stationId))
            ->selectRaw('SUM(CASE WHEN station_items.quantity > 0 AND station_items.quantity <= items.reorder_point THEN 1 ELSE 0 END) AS low_stock, SUM(CASE WHEN station_items.quantity <= 0 THEN 1 ELSE 0 END) AS out_of_stock')->first();

        $search = trim($filters['search'] ?? '');
        $orders = (clone $todayOrders)->where('transaction_type', 'SALE')->with(['station', 'cashier', 'customer'])
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('order_number', 'like', "%{$search}%")
                ->orWhere('or_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('employee_number', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")->orWhere('middle_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                ->orWhereHas('cashier', fn ($cashier) => $cashier->where('name', 'like', "%{$search}%"))))
            ->when(isset($filters['payment_method']), fn ($query) => $query->where('payment_method', $filters['payment_method']))
            ->orderByDesc('ordered_at')->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 10))->withQueryString();

        return response()->json([
            'date' => $today->toDateString(),
            'stations' => $stations,
            'summary' => [
                'sales' => $this->money($salesBeforeRefunds - $refunds['economic']),
                'salesBeforeRefunds' => $this->money($salesBeforeRefunds),
                'economicRefunds' => $this->money($refunds['economic']),
                'refundCount' => $refunds['refund_count'],
                'seniorDiscounts' => $this->money((int) $totals->senior),
                ...RefundReportingService::remittanceState($stationId),
                'transactions' => (int) $totals->transactions,
                'cash' => $this->money((int) $totals->cash),
                'credit' => $this->money((int) $totals->credit),
                'unremittedCash' => $this->money((int) $unremittedCash),
                'lowStock' => (int) $stock->low_stock,
                'outOfStock' => (int) $stock->out_of_stock,
                'misc' => $this->money((int) $totals->misc),
                'voidSales' => $this->money((int) $totals->void_sales),
                ...($isManager ? [
                    'activeCashiers' => User::query()->where('role', UserRole::EndUser->value)
                        ->where('station_id', $stationId)->where('is_active', true)->count(),
                ] : []),
                'pendingProduction' => Production::query()
                    ->whereIn('status', Production::storageStatuses(Production::STATUS_PENDING_CONFIRMATION))
                    ->when($stationId, fn ($query) => $query->where('station_id', $stationId))->count(),
            ],
            'orders' => OrderHistoryResource::collection($orders)->response()->getData(true),
            'refunds' => RefundResource::collection($refundPage)->response()->getData(true),
        ]);
    }

    private function money(int $cents): string
    {
        return bcdiv((string) $cents, '100', 2);
    }
}
