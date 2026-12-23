<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSaleRemittanceRequest;
use App\Http\Resources\SaleRemittanceResource;
use App\Models\Order;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleRemittanceController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'status_sort' => ['nullable', 'in:asc,desc'],
        ]);
        $stationId = $this->stationAccess->stationId($request->user());
        $search = trim($validated['search'] ?? '');
        $orders = Order::query()->select('orders.*')->cashRemittanceHistory()->withCashRemittanceState()->withSum('itemVoids', 'amount')
            ->when($stationId, fn ($query) => $query->where('station_id', $stationId))
            ->with(['customer', 'station', 'cashier', 'remittedBy'])
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->where('order_number', 'like', "%{$search}%")
                ->orWhere('or_number', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('employee_number', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")->orWhere('middle_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))
                ->orWhereHas('cashier', fn ($cashier) => $cashier->where('name', 'like', "%{$search}%"))))
            ->when(isset($validated['from_date']), fn ($query) => $query->where('ordered_at', '>=', CarbonImmutable::parse($validated['from_date'], 'Asia/Manila')->startOfDay()->utc()))
            ->when(isset($validated['to_date']), fn ($query) => $query->where('ordered_at', '<', CarbonImmutable::parse($validated['to_date'], 'Asia/Manila')->addDay()->startOfDay()->utc()))
            ->when(isset($validated['status_sort']), fn ($query) => $query->orderByRaw(
                'CASE WHEN remitted_at IS NULL THEN 0 ELSE 1 END '.($validated['status_sort'] === 'asc' ? 'ASC' : 'DESC')
            ));

        $dateRange = $this->matchingDateRange($orders, 'ordered_at');
        $page = $orders->orderByDesc('ordered_at')->orderByDesc('id')->paginate($this->pageSize($request))->withQueryString();

        return SaleRemittanceResource::collection($page)->additional(['meta' => ['date_range' => $dateRange]])->response();
    }

    public function store(StoreSaleRemittanceRequest $request): JsonResponse
    {
        $managerStationId = $this->stationAccess->stationId($request->user());
        $ids = collect($request->validated('order_ids'))->sort()->values();
        $result = DB::transaction(function () use ($ids, $request, $managerStationId) {
            $this->stationAccess->recheckManager($request->user());
            $orders = Order::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($orders->count() !== $ids->count()) {
                abort(409, 'One or more selected Orders no longer exist. Nothing was remitted.');
            }
            if ($managerStationId && $orders->contains(fn (Order $order) => $order->station_id !== $managerStationId)) {
                abort(404);
            }
            if ($orders->contains(fn (Order $order) => $order->payment_method !== 'cash' || $order->status === 'VOIDED' || $order->remitted_at !== null)) {
                abort(409, 'One or more selected Orders are no longer eligible. Nothing was remitted.');
            }
            // Read payout state after locking every selected Order, the shared write boundary.
            $cashState = Order::query()->select('id')->whereIn('id', $ids)->withCashRemittanceState()->get();
            abort_if($cashState->contains(fn (Order $order) => $order->cash_payout_pending > 0), 409,
                'A selected Order has an unresolved cash payout. Nothing was remitted.');
            abort_if($cashState->contains(fn (Order $order) => $order->confirmed_cash_payout > 0
                && bccomp((string) $order->remittable_cash_amount, '0', 2) <= 0), 409,
                'A selected Order has no cash left to remit. Nothing was remitted.');
            $totalCents = $cashState->sum(fn (Order $order) => (int) bcmul((string) $order->remittable_cash_amount, '100', 0));
            $total = bcdiv((string) $totalCents, '100', 2);
            $expectedTotal = $request->validated('expected_total');
            abort_if($expectedTotal !== null && bccomp($expectedTotal, $total, 2) !== 0, 409,
                'The remittance amount changed. Review the current total before confirming. Nothing was remitted.');
            $remittedAt = now();
            Order::query()->whereIn('id', $ids)->update(['remitted_at' => $remittedAt, 'remitted_by_id' => $request->user()->id]);
            $stations = $orders->pluck('station_id')->unique()->sort()->values();
            $deductions = $cashState->reduce(fn (string $amount, Order $order) => bcadd($amount, (string) $order->confirmed_cash_payout, 2), '0.00');
            app(AuditLogService::class)->record(
                AuditModule::SaleRemittance, AuditAction::Remitted,
                $stations->count() === 1 ? $orders->first()->station : null,
                oldValues: ['status' => 'NOT_REMITTED'],
                newValues: ['status' => 'REMITTED', 'cash_amount' => $total, 'confirmed_refund_amount' => $deductions,
                    'order_count' => $orders->count()],
                metadata: ['order_ids' => $orders->modelKeys(), 'station_ids' => $stations->all()],
                eventKey: 'remittance:first-order:'.$orders->first()->id,
            );

            return [$orders->count(), $total, $remittedAt];
        });

        return response()->json(['message' => 'Sales remitted successfully.', 'remittedCount' => $result[0], 'remitTotal' => $result[1], 'remittedAt' => $result[2]->toISOString(), 'remittedBy' => ['id' => $request->user()->id, 'name' => $request->user()->name]]);
    }
}
