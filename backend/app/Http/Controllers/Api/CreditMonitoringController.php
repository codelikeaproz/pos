<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CreditMonitoringResource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Station;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CreditMonitoringController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'customer_sort' => ['nullable', 'in:asc,desc'],
            'status' => ['nullable', 'in:unpaid,partially_paid,paid'],
        ]);
        $search = trim($validated['search'] ?? '');
        $stationId = $this->stationAccess->stationId($request->user());
        $effective = Order::effectiveAmountSql();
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
            ->when(isset($validated['status']), function ($query) use ($validated, $effective) {
                $paid = '(SELECT COALESCE(SUM(amount), 0) FROM credit_payments WHERE credit_payments.order_id = orders.id)';
                $query->whereRaw(match ($validated['status']) {
                    'paid' => "orders.status != 'VOIDED' AND {$paid} >= {$effective}",
                    'partially_paid' => "orders.status != 'VOIDED' AND {$paid} > 0 AND {$paid} < {$effective}",
                    default => "orders.status != 'VOIDED' AND {$paid} = 0",
                });
            });

        // Stream all filtered DECIMAL amounts and add integer cents, independent of pagination.
        $totalCents = 0;
        foreach ((clone $orders)->cursor() as $order) {
            $effectiveCents = $this->cents($order->netAmount());
            $totalCents += $effectiveCents - min($this->cents($order->credit_payments_sum_amount ?? '0.00'), $effectiveCents);
        }
        $totalAmount = intdiv($totalCents, 100).'.'.str_pad((string) ($totalCents % 100), 2, '0', STR_PAD_LEFT);
        $orders->with(['customer', 'station', 'cashier'])
            ->when(isset($validated['customer_sort']), fn ($query) => $query->orderBy(
                Customer::query()->select('first_name')->whereColumn('customers.id', 'orders.customer_id'),
                $validated['customer_sort']
            ))
            ->orderByDesc('ordered_at')->orderByDesc('id');

        if ($request->routeIs('credit-monitoring.print')) {
            $rows = $orders->get()->map(function (Order $order) use ($request): array {
                $data = (new CreditMonitoringResource($order))->resolve($request);

                return [
                    'orNumber' => $data['orNumber'],
                    'stationName' => $data['station']['name'],
                    'transactionType' => $data['transactionType'],
                    'orderedAt' => $data['orderedAt'],
                    'customerName' => $data['customer']['name'] ?? null,
                    'totalAmount' => $data['totalAmount'],
                    'totalPaid' => $data['totalPaid'],
                    'outstandingBalance' => $data['outstandingBalance'],
                    'ageDays' => $data['ageDays'],
                    'status' => $data['status'],
                ];
            });

            return response()->json([
                'rows' => $rows,
                'totalOutstanding' => $totalAmount,
                'stationName' => $stationId === null ? 'All Stations' : Station::query()->findOrFail($stationId)->name,
                'fromDate' => $validated['from_date'] ?? null,
                'toDate' => $validated['to_date'] ?? null,
            ]);
        }

        $page = $orders->paginate($this->pageSize($request))->withQueryString();

        return CreditMonitoringResource::collection($page)->additional(['totalOutstanding' => $totalAmount, 'totalAmount' => $totalAmount])->response();
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->stationAccess->stationId($request->user());
        abort_unless($order->payment_method === 'credit', 404);
        $this->stationAccess->authorize($request->user(), $order->station_id);
        $order->load(['customer', 'station', 'cashier', 'creditPayments.recordedBy'])->loadSum('creditPayments', 'amount')->loadSum('itemVoids', 'amount');

        return response()->json(['order' => (new CreditMonitoringResource($order))->resolve($request)]);
    }

    private function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
