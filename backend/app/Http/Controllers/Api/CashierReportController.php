<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashierReportController extends Controller
{
    public function index(Request $request, StationAccessService $stationAccess): JsonResponse
    {
        $filters = $this->filters($request);
        [$from, $to] = $this->dateRange($filters['period'] ?? 'today', $filters);
        $stationId = $stationAccess->stationId($request->user(), $filters['station_id'] ?? null);
        $cashiers = collect($stationId ? $this->cashierReports($stationId, $from, $to) : []);
        $costing = $request->user()->role === UserRole::Costing;
        $cashierOptions = $costing
            ? User::query()->where(fn ($query) => $query
                ->whereIn('id', $cashiers->pluck('cashier.id'))
                ->orWhere(fn ($active) => $active->where('station_id', $stationId)
                    ->where('role', UserRole::EndUser->value)->where('is_active', true)))
                ->orderBy('name')->orderBy('id')->get(['id', 'name'])
            : [];
        if ($costing && isset($filters['cashier_id'])) {
            $cashiers = $cashiers->where('cashier.id', (int) $filters['cashier_id']);
        }

        return response()->json([
            'filters' => $this->filterResponse($filters, $from, $to, $stationId),
            'stations' => Station::query()->when($stationAccess->isStationScoped($request->user()), fn ($query) => $query->whereKey($stationId))->orderBy('name')->get(['id', 'name']),
            'cashiers' => $cashiers->values(),
            'cashierOptions' => $cashierOptions,
        ]);
    }

    /** @return array<string, mixed> */
    private function filters(Request $request): array
    {
        return $request->validate([
            'period' => ['nullable', 'in:today,yesterday,this_week,this_month,custom'],
            'from' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'to' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:from'],
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'cashier_id' => ['nullable', 'integer', 'min:1'],
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    private function cashierReports(int $stationId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = Order::query()
            ->where('orders.station_id', $stationId)
            ->whereIn('orders.transaction_type', ['SALE', 'MISC'])
            ->whereIn('orders.status', ['COMPLETED', 'PARTIALLY_VOIDED'])
            ->where('orders.ordered_at', '>=', $from->toDateTimeString())
            ->where('orders.ordered_at', '<', $to->toDateTimeString());

        $orderVoids = DB::table('order_item_voids')->selectRaw('order_id, SUM(amount) AS voided_amount')->groupBy('order_id');
        $totals = (clone $orders)->whereHas('orderItems')
            ->leftJoinSub($orderVoids, 'order_void_totals', fn ($join) => $join->on('order_void_totals.order_id', '=', 'orders.id'))
            ->selectRaw('orders.cashier_id, SUM(ROUND(orders.discount_amount * 100)) AS senior_discount_cents, SUM(orders.total_amount - COALESCE(order_void_totals.voided_amount, 0)) AS total')
            ->groupBy('orders.cashier_id')->get()->keyBy('cashier_id');

        $voids = DB::table('order_item_voids')->selectRaw('order_item_id, SUM(quantity) AS voided_quantity, SUM(amount) AS voided_amount')->groupBy('order_item_id');
        $remainingQuantity = 'SUM(order_items.quantity) - COALESCE(SUM(void_totals.voided_quantity), 0)';
        $items = $orders->toBase()->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->leftJoinSub($voids, 'void_totals', fn ($join) => $join->on('void_totals.order_item_id', '=', 'order_items.id'))
            ->groupBy('orders.cashier_id', 'order_items.item_code', 'order_items.item_name', 'order_items.unit', 'order_items.unit_price')
            ->havingRaw("ROUND({$remainingQuantity}, 2) > 0")
            ->orderBy('order_items.item_name')
            ->selectRaw("orders.cashier_id, order_items.item_code, order_items.item_name, order_items.unit, order_items.unit_price, {$remainingQuantity} AS quantity, SUM(order_items.subtotal) - COALESCE(SUM(void_totals.voided_amount), 0) AS amount")
            ->get()->groupBy('cashier_id');

        $users = User::query()->whereIn('id', $items->keys())->get(['id', 'name'])->keyBy('id');

        return $items->map(function ($lines, $cashierId) use ($totals, $users) {
            $user = $users->get($cashierId);
            $summary = $totals->get($cashierId);

            return [
                'cashier' => ['id' => (int) $cashierId, 'name' => $user?->name ?? 'Unknown User'],
                'items' => $lines->map(fn ($item) => [
                    'itemCode' => $item->item_code,
                    'itemName' => $item->item_name,
                    'quantity' => number_format((float) $item->quantity, 2, '.', ''),
                    'unit' => $item->unit,
                    'unitPrice' => $this->money($this->cents($item->unit_price)),
                    'amount' => $this->money($this->cents($item->amount)),
                ])->values()->all(),
                'subtotal' => $this->money($lines->sum(fn ($item) => $this->cents($item->amount))),
                'seniorDiscountTotal' => $this->money((int) ($summary?->senior_discount_cents ?? 0)),
                'total' => $this->money($this->cents($summary?->total ?? 0)),
            ];
        })->sortBy(fn ($report) => $report['cashier']['name'])->values()->all();
    }

    /** @param array<string, mixed> $filters */
    private function dateRange(string $period, array $filters): array
    {
        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        [$from, $to] = match ($period) {
            'yesterday' => [$today->subDay(), $today],
            'this_week' => [$today->startOfWeek(), $today->addDay()],
            'this_month' => [$today->startOfMonth(), $today->addDay()],
            'custom' => [CarbonImmutable::parse($filters['from'], 'Asia/Manila')->startOfDay(), CarbonImmutable::parse($filters['to'], 'Asia/Manila')->addDay()->startOfDay()],
            default => [$today, $today->addDay()],
        };

        return [$from->utc(), $to->utc()];
    }

    /** @param array<string, mixed> $filters */
    private function filterResponse(array $filters, CarbonImmutable $from, CarbonImmutable $to, ?int $stationId): array
    {
        return [
            'period' => $filters['period'] ?? 'today',
            'from' => $from->setTimezone('Asia/Manila')->toDateString(),
            'to' => $to->subSecond()->setTimezone('Asia/Manila')->toDateString(),
            'stationId' => $stationId,
        ];
    }

    private function cents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function money(int $cents): string
    {
        return sprintf('%s%d.%02d', $cents < 0 ? '-' : '', abs(intdiv($cents, 100)), abs($cents % 100));
    }
}
