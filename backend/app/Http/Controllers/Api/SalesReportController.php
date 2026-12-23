<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderDetailResource;
use App\Http\Resources\OrderHistoryResource;
use App\Http\Resources\RefundResource;
use App\Models\Order;
use App\Models\Station;
use App\Services\AuditLogService;
use App\Services\RefundReportingService;
use App\Services\ReportExportService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SalesReportController extends Controller
{
    public function __construct(private StationAccessService $stationAccess, private AuditLogService $audit) {}

    public function index(Request $request): JsonResponse
    {
        return RefundReportingService::snapshot(fn () => $this->report($request));
    }

    private function report(Request $request): JsonResponse
    {
        $filters = $this->filters($request);

        $period = $filters['period'] ?? 'this_month';
        [$from, $to] = $this->dateRange($period, $filters);
        $query = $this->filteredOrders($filters, $from, $to);
        $refunds = $this->filteredRefunds($filters, $from, $to);
        $summary = $this->summary($query) + $this->refundSummary($refunds, $to);
        $summary['netEconomicSales'] = bcsub($summary['totalSales'], $summary['economicRefunds'], 2);
        $summary['payoutsConfirmedInPeriod'] = RefundReportingService::money(array_sum(RefundReportingService::confirmedPayouts(
            $from->toDateTimeString(), $to->toDateTimeString(), $filters['station_id'] ?? null, $this->filteredOrders($filters)
        )));
        $orders = (clone $query)->with(['station', 'cashier', 'customer'])->withSum('itemVoids', 'amount')
            ->orderByDesc('ordered_at')->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 10))->withQueryString();

        return response()->json([
            'filters' => ['period' => $period, 'from' => $from->setTimezone('Asia/Manila')->toDateString(), 'to' => $to->subSecond()->setTimezone('Asia/Manila')->toDateString()],
            'stations' => $this->stationAccess->isStationScoped($request->user())
                ? Station::query()->whereKey($request->user()->station_id)->get(['id', 'name'])
                : Station::query()->orderBy('name')->get(['id', 'name']),
            'summary' => $summary,
            'orders' => OrderHistoryResource::collection($orders)->response()->getData(true),
            'refunds' => RefundResource::collection($refunds->paginate((int) ($filters['refund_per_page'] ?? $filters['per_page'] ?? 10), ['*'], 'refund_page')->withQueryString()
                ->through(fn ($refund) => $refund->setAttribute('report_as_of', $to)))
                ->response()->getData(true),
        ]);
    }

    public function export(Request $request, ReportExportService $exporter): BinaryFileResponse
    {
        return RefundReportingService::snapshot(fn () => $this->workbook($request, $exporter));
    }

    private function workbook(Request $request, ReportExportService $exporter): BinaryFileResponse
    {
        $actor = $this->stationAccess->recheckActor($request->user());
        $generatedAt = CarbonImmutable::now('Asia/Manila');
        $filters = $this->filters($request);
        $period = $filters['period'] ?? 'this_month';
        [$from, $to] = $this->dateRange($period, $filters);
        $query = $this->filteredOrders($filters, $from, $to);
        $refunds = $this->filteredRefunds($filters, $from, $to);
        $summary = $this->summary($query) + $this->refundSummary($refunds, $to);
        $summary['netEconomicSales'] = bcsub($summary['totalSales'], $summary['economicRefunds'], 2);
        $orders = (clone $query)->with(['station', 'cashier', 'customer'])->withSum('itemVoids', 'amount')
            ->orderByDesc('ordered_at')->orderByDesc('id')->lazy(500);
        $fromDate = $from->setTimezone('Asia/Manila')->toDateString();
        $toDate = $to->subSecond()->setTimezone('Asia/Manila')->toDateString();
        $station = isset($filters['station_id']) ? Station::query()->findOrFail($filters['station_id']) : null;
        $path = $exporter->sales($orders, $summary, [
            'from' => CarbonImmutable::parse($fromDate)->format('F j, Y'),
            'to' => CarbonImmutable::parse($toDate)->format('F j, Y'),
            'station' => $station?->name ?? 'All Stations',
            'payment' => ($filters['payment_method'] ?? null) === 'cash' ? 'Cash' : (($filters['payment_method'] ?? null) === 'credit' ? 'Credit / Utang' : 'All'),
            'search' => trim($filters['search'] ?? ''),
            'generatedAt' => $generatedAt->format('F j, Y g:i A'),
            'asOf' => $to,
        ], $refunds->with('order.station:id,name')->lazy(500));

        try {
            $metadata = ['report' => 'SALES', 'from' => $fromDate, 'to' => $toDate,
                'search_applied' => filled($filters['search'] ?? null)];
            if (isset($filters['payment_method'])) {
                $metadata['payment_method'] = $filters['payment_method'];
            }
            $this->audit->record(AuditModule::Reports, AuditAction::ExportGenerated, $station, metadata: $metadata, actorSnapshot: $actor);
        } catch (\Throwable $error) {
            unlink($path);

            throw $error;
        }

        return response()->download($path, "sales-report-{$fromDate}-to-{$toDate}.xlsx", ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless(in_array($order->transaction_type, ['SALE', 'MISC'], true), 404);
        $this->stationAccess->stationId($request->user());
        $this->stationAccess->authorize($request->user(), $order->station_id);

        return response()->json(['order' => (new OrderDetailResource($order->load(['station', 'cashier', 'customer', 'voidedBy', 'orderItems.voids.voidedBy'])->loadSum('itemVoids', 'amount')))->resolve($request)]);
    }

    /** @param array<string, mixed> $filters */
    private function filteredOrders(array $filters, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): Builder
    {
        $search = trim($filters['search'] ?? '');

        return Order::query()
            ->whereIn('transaction_type', ['SALE', 'MISC'])
            ->when($from !== null, fn ($query) => $query->where('ordered_at', '>=', $from->toDateTimeString()))
            ->when($to !== null, fn ($query) => $query->where('ordered_at', '<', $to->toDateTimeString()))
            ->when(isset($filters['station_id']), fn ($query) => $query->where('station_id', $filters['station_id']))
            ->when(isset($filters['payment_method']), fn ($query) => $query->where('payment_method', $filters['payment_method']))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->where('order_number', 'like', "%{$search}%")
                ->orWhere('or_number', 'like', "%{$search}%")
                ->orWhere('misc_reference_number', 'like', "%{$search}%")
                ->orWhere('misc_payer_name', 'like', "%{$search}%")
                ->orWhere('misc_description', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('employee_number', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")->orWhere('middle_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                ->orWhereHas('cashier', fn ($cashier) => $cashier->where('name', 'like', "%{$search}%"))
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))));
    }

    private function filteredRefunds(array $filters, CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return RefundReportingService::period($from->toDateTimeString(), $to->toDateTimeString(), $filters['station_id'] ?? null,
            $this->filteredOrders($filters))
            ->with(['order.cashier:id,name', 'station:id,name', 'processor:id,name', 'payout.paidBy:id,name'])
            ->orderByDesc('refunds.refunded_at')->orderByDesc('refunds.id');
    }

    private function refundSummary(Builder $refunds, CarbonImmutable $to): array
    {
        $totals = RefundReportingService::summary((clone $refunds)->reorder(), $to->toDateTimeString());

        return [
            'refundCount' => $totals['refund_count'],
            'economicRefunds' => $this->money($totals['economic']),
            'refundReceivableReductions' => $this->money($totals['debt_reduction']),
            'refundCashObligations' => $this->money($totals['cash_obligation']),
            'refundCashConfirmed' => $this->money($totals['confirmed']),
            'refundCashPending' => $this->money($totals['pending']),
        ];
    }

    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'period' => ['nullable', 'in:today,yesterday,this_week,this_month,custom'],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'payment_method' => ['nullable', 'in:cash,credit'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
            'refund_page' => ['nullable', 'integer', 'min:1'],
            'refund_per_page' => ['nullable', 'integer', 'in:10,20,50,100'],
        ]);
        $stationId = $this->stationAccess->stationId($request->user(), $filters['station_id'] ?? null);
        if ($stationId !== null) {
            $filters['station_id'] = $stationId;
        }

        return $filters;
    }

    private function summary(Builder $query): array
    {
        $effective = Order::effectiveAmountSql();
        $amounts = (clone $query)->select('transaction_type', 'payment_method')
            ->selectRaw("ROUND(({$effective}) * 100) AS net_cents, ROUND((total_amount - ({$effective})) * 100) AS void_cents, ROUND(discount_amount * 100) AS discount_cents");
        $totals = DB::query()->fromSub($amounts, 'amounts')->selectRaw("
            COUNT(*) AS transactions,
            COALESCE(SUM(net_cents), 0) AS total_sales,
            COALESCE(SUM(CASE WHEN transaction_type = 'SALE' THEN net_cents ELSE 0 END), 0) AS product_sales,
            COALESCE(SUM(CASE WHEN transaction_type = 'MISC' THEN net_cents ELSE 0 END), 0) AS misc_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN net_cents ELSE 0 END), 0) AS cash_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'credit' THEN net_cents ELSE 0 END), 0) AS credit_sales,
            COALESCE(SUM(CASE WHEN transaction_type = 'SALE' AND payment_method = 'cash' THEN net_cents ELSE 0 END), 0) AS cash_product_sales,
            COALESCE(SUM(CASE WHEN transaction_type = 'SALE' AND payment_method = 'credit' THEN net_cents ELSE 0 END), 0) AS customer_receivable_sales,
            COALESCE(SUM(discount_cents), 0) AS senior_discounts,
            COALESCE(SUM(void_cents), 0) AS void_sales
        ")->first();

        return [
            'transactions' => (int) $totals->transactions,
            'totalSales' => $this->money((int) $totals->total_sales),
            'productSales' => $this->money((int) $totals->product_sales),
            'miscSales' => $this->money((int) $totals->misc_sales),
            'cashSales' => $this->money((int) $totals->cash_sales),
            'creditSales' => $this->money((int) $totals->credit_sales),
            'cashProductSales' => $this->money((int) $totals->cash_product_sales),
            'customerReceivableSales' => $this->money((int) $totals->customer_receivable_sales),
            'seniorDiscounts' => $this->money((int) $totals->senior_discounts),
            'voidSales' => $this->money((int) $totals->void_sales),
        ];
    }

    private function money(int $cents): string
    {
        return bcdiv((string) $cents, '100', 2);
    }

    /** @param array<string, mixed> $filters
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function dateRange(string $period, array $filters): array
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        [$from, $to] = match ($period) {
            'today' => [$today, $today->addDay()],
            'yesterday' => [$today->subDay(), $today],
            'this_week' => [$today->startOfWeek(), $today->addDay()],
            'custom' => [CarbonImmutable::parse($filters['from'], 'Asia/Manila')->startOfDay(), CarbonImmutable::parse($filters['to'], 'Asia/Manila')->addDay()->startOfDay()],
            default => [$today->startOfMonth(), $today->addDay()],
        };

        return [$from->utc(), $to->utc()];
    }
}
