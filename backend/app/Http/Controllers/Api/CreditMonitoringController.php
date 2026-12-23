<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Http\Controllers\Controller;
use App\Http\Resources\CreditMonitoringResource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Station;
use App\Services\AuditLogService;
use App\Services\RefundReportingService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditMonitoringController extends Controller
{
    public function __construct(private StationAccessService $stationAccess, private AuditLogService $audit) {}

    public function index(Request $request): JsonResponse
    {
        return RefundReportingService::snapshot(fn () => $this->report($request));
    }

    private function report(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'customer_sort' => ['nullable', 'in:asc,desc'],
            'status' => ['nullable', 'in:unpaid,partially_paid,paid,refunded'],
        ]);
        $print = $request->routeIs('credit-monitoring.print');
        $actor = $print ? $this->stationAccess->recheckActor($request->user()) : $request->user();
        $search = trim($validated['search'] ?? '');
        $stationId = $this->stationAccess->stationId($actor);
        $effective = Order::creditChargeSql();
        $adjustment = Order::receivableAdjustmentSql();
        $orders = Order::query()->where('payment_method', 'credit')
            ->when($stationId, fn ($query) => $query->where('station_id', $stationId))
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->where('or_number', 'like', "%{$search}%")
                ->orWhere('order_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('employee_number', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")->orWhere('middle_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))
                ->orWhereHas('cashier', fn ($cashier) => $cashier->where('name', 'like', "%{$search}%"))))
            ->when(isset($validated['from_date']), fn ($query) => $query->where('ordered_at', '>=',
                CarbonImmutable::parse($validated['from_date'], 'Asia/Manila')->startOfDay()->utc()->toDateTimeString()))
            ->when(isset($validated['to_date']), fn ($query) => $query->where('ordered_at', '<',
                CarbonImmutable::parse($validated['to_date'], 'Asia/Manila')->addDay()->startOfDay()->utc()->toDateTimeString()))
            ->withSum('creditPayments', 'amount')
            ->withSum('itemVoids', 'amount')
            ->withSum('refunds as receivable_adjustment', 'receivable_adjustment_amount')
            ->withCreditPayoutSummary()
            ->when(isset($validated['status']), function ($query) use ($validated, $effective, $adjustment) {
                $paid = '(SELECT COALESCE(SUM(amount), 0) FROM credit_payments WHERE credit_payments.order_id = orders.id)';
                $refunded = "(ROUND({$effective} * 100) = 0 AND {$adjustment} > 0)";
                $query->whereRaw(match ($validated['status']) {
                    'paid' => "orders.status != 'VOIDED' AND NOT {$refunded} AND ROUND({$paid} * 100) >= ROUND({$effective} * 100)",
                    'partially_paid' => "orders.status != 'VOIDED' AND {$paid} > 0 AND {$paid} < {$effective}",
                    'refunded' => "orders.status != 'VOIDED' AND {$refunded}",
                    default => "orders.status != 'VOIDED' AND NOT {$refunded} AND {$paid} = 0",
                });
            });

        $balances = (clone $orders)->selectRaw(Order::effectiveAmountSql().' AS historical_amount')
            ->selectRaw($effective.' AS adjusted_amount')->toBase();
        $payment = 'COALESCE(credit_payments_sum_amount, 0)';
        $totals = DB::query()->fromSub($balances, 'credit_balances')->selectRaw("
            COALESCE(SUM(ROUND(historical_amount * 100)), 0) AS creditAmount,
            COALESCE(SUM(ROUND({$payment} * 100)), 0) AS totalPaid,
            COALESCE(SUM(ROUND(COALESCE(receivable_adjustment, 0) * 100)), 0) AS receivableReductions,
            COALESCE(SUM(CASE WHEN adjusted_amount > {$payment} THEN ROUND((adjusted_amount - {$payment}) * 100) ELSE 0 END), 0) AS outstanding,
            COALESCE(SUM(ROUND(COALESCE(credit_cash_returned, 0) * 100)), 0) AS confirmedCashReturned,
            COALESCE(SUM(ROUND((COALESCE(credit_cash_obligations, 0) - COALESCE(credit_cash_returned, 0)) * 100)), 0) AS pendingCashPayout
        ")->first();
        $reconciliation = array_map(fn ($cents) => RefundReportingService::money((int) $cents), (array) $totals);
        $totalAmount = $reconciliation['outstanding'];
        $orders->with(['customer', 'station', 'cashier'])
            ->when(isset($validated['customer_sort']), fn ($query) => $query->orderBy(
                Customer::query()->select('first_name')->whereColumn('customers.id', 'orders.customer_id'),
                $validated['customer_sort']
            ))
            ->orderByDesc('ordered_at')->orderByDesc('id');

        if ($print) {
            $rows = $orders->get()->map(function (Order $order) use ($request): array {
                $data = (new CreditMonitoringResource($order))->resolve($request);

                return [
                    'orNumber' => $data['orNumber'],
                    'stationName' => $data['station']['name'],
                    'transactionType' => $data['transactionType'],
                    'orderedAt' => $data['orderedAt'],
                    'customerName' => $data['customer']['name'] ?? null,
                    'totalAmount' => $data['netAmount'],
                    'totalPaid' => $data['totalPaid'],
                    'outstandingBalance' => $data['outstandingBalance'],
                    'ageDays' => $data['ageDays'],
                    'status' => $data['status'],
                ];
            });

            $station = $stationId === null ? null : Station::query()->findOrFail($stationId);
            $this->audit->record(AuditModule::Reports, AuditAction::ReportGenerated, $station, metadata: [
                'report' => 'CREDIT_MONITORING',
                'search_applied' => $search !== '',
                'status_filter_applied' => isset($validated['status']),
                ...array_filter(['from' => $validated['from_date'] ?? null, 'to' => $validated['to_date'] ?? null]),
            ], actorSnapshot: $actor);

            return response()->json([
                'rows' => $rows,
                'totalOutstanding' => $totalAmount,
                'reconciliation' => $reconciliation,
                'stationName' => $station?->name ?? 'All Stations',
                'fromDate' => $validated['from_date'] ?? null,
                'toDate' => $validated['to_date'] ?? null,
            ]);
        }

        $dateRange = $this->matchingDateRange($orders, 'ordered_at');
        $page = $orders->paginate($this->pageSize($request))->withQueryString();

        return CreditMonitoringResource::collection($page)->additional([
            'meta' => ['date_range' => $dateRange],
            'totalOutstanding' => $totalAmount, 'totalAmount' => $totalAmount, 'reconciliation' => $reconciliation,
        ])->response();
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->stationAccess->stationId($request->user());
        abort_unless($order->payment_method === 'credit', 404);
        $this->stationAccess->authorize($request->user(), $order->station_id);
        $order->load(['customer', 'station', 'cashier', 'creditPayments.recordedBy'])->loadSum('creditPayments', 'amount')->loadSum('itemVoids', 'amount')
            ->loadSum('refunds as receivable_adjustment', 'receivable_adjustment_amount');

        return response()->json(['order' => (new CreditMonitoringResource($order))->resolve($request)]);
    }
}
