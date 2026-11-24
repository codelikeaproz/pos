<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Station;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashierReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        [$from, $to] = $this->dateRange($filters['period'] ?? 'today', $filters);
        $stationId = $this->stationId($request, $filters);

        return response()->json([
            'filters' => $this->filterResponse($filters, $from, $to, $stationId),
            'stations' => $this->stations($request),
            'cashiers' => $stationId ? $this->cashierReports($stationId, $from, $to) : [],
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
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function stationId(Request $request, array $filters): ?int
    {
        $user = $request->user();
        if (in_array($user->role, [UserRole::EndUser, UserRole::Manager], true)) {
            abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');

            return (int) $user->station_id;
        }

        return isset($filters['station_id']) ? (int) $filters['station_id'] : null;
    }

    private function stations(Request $request): array
    {
        if (in_array($request->user()->role, [UserRole::EndUser, UserRole::Manager], true)) {
            return Station::query()->whereKey($request->user()->station_id)->get(['id', 'name'])->all();
        }

        return Station::query()->orderBy('name')->get(['id', 'name'])->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function cashierReports(int $stationId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orderVoids = DB::table('order_item_voids')->selectRaw('order_id, SUM(amount) AS voided_amount')->groupBy('order_id');
        $totals = Order::query()->leftJoinSub($orderVoids, 'order_void_totals', fn ($join) => $join->on('order_void_totals.order_id', '=', 'orders.id'))
            ->where('orders.transaction_type', 'SALE')
            ->where('orders.station_id', $stationId)
            ->where('orders.ordered_at', '>=', $from->toDateTimeString())->where('orders.ordered_at', '<', $to->toDateTimeString())
            ->selectRaw("orders.cashier_id, COALESCE(SUM(CASE WHEN orders.status = 'VOIDED' THEN 0 ELSE orders.total_amount - COALESCE(order_void_totals.voided_amount, 0) END), 0) AS total")
            ->groupBy('orders.cashier_id')->get()->keyBy('cashier_id');

        $voids = DB::table('order_item_voids')->selectRaw('order_item_id, SUM(quantity) AS voided_quantity, SUM(amount) AS voided_amount')->groupBy('order_item_id');
        $items = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoinSub($voids, 'void_totals', fn ($join) => $join->on('void_totals.order_item_id', '=', 'order_items.id'))
            ->where('orders.station_id', $stationId)
            ->where('orders.transaction_type', 'SALE')
            ->where('orders.ordered_at', '>=', $from->toDateTimeString())->where('orders.ordered_at', '<', $to->toDateTimeString())
            ->groupBy('orders.cashier_id', 'order_items.item_code', 'order_items.item_name', 'order_items.unit', 'order_items.unit_price')
            ->orderBy('order_items.item_name')
            ->selectRaw('orders.cashier_id, order_items.item_code, order_items.item_name, order_items.unit, order_items.unit_price, SUM(order_items.quantity) - COALESCE(SUM(void_totals.voided_quantity), 0) AS quantity, SUM(order_items.subtotal) - COALESCE(SUM(void_totals.voided_amount), 0) AS amount')
            ->get()->groupBy('cashier_id');

        $users = User::query()->whereIn('id', $totals->keys())->get(['id', 'name'])->keyBy('id');

        return $totals->map(function ($total, $cashierId) use ($items, $users) {
            $user = $users->get($cashierId);

            return [
                'cashier' => ['id' => (int) $cashierId, 'name' => $user?->name ?? 'Unknown User'],
                'items' => $items->get($cashierId, collect())->map(fn ($item) => [
                    'itemCode' => $item->item_code,
                    'itemName' => $item->item_name,
                    'quantity' => number_format((float) $item->quantity, 2, '.', ''),
                    'unit' => $item->unit,
                    'unitPrice' => $this->money($this->cents($item->unit_price)),
                    'amount' => $this->money($this->cents($item->amount)),
                ])->values()->all(),
                'total' => $this->money($this->cents($total->total)),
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
        return number_format($cents / 100, 2, '.', '');
    }
}
