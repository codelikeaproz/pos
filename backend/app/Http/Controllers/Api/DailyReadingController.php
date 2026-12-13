<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Station;
use App\Services\RefundReportingService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyReadingController extends Controller
{
    private const TIMEZONE = 'Asia/Manila';

    private const LABELS = [
        'CASH_PRODUCT_SALE' => 'Cash / Product Sale',
        'CUSTOMER_RECEIVABLE' => 'Customer Receivable',
        'MISC' => 'MISC',
    ];

    public function stations(): JsonResponse
    {
        return response()->json(['stations' => Station::query()->orderBy('name')->get(['id', 'name'])]);
    }

    public function index(Request $request, StationAccessService $stationAccess): JsonResponse
    {
        return RefundReportingService::snapshot(fn () => $this->reading($request, $stationAccess));
    }

    private function reading(Request $request, StationAccessService $stationAccess): JsonResponse
    {
        $user = $request->user();
        $today = CarbonImmutable::today(self::TIMEZONE);
        $dateRules = ['date_format:Y-m-d', 'before_or_equal:'.$today->toDateString()];
        $rules = [
            'date' => ['required_without:from', 'prohibits:from,to', ...$dateRules],
            'from' => ['required_without:date', ...$dateRules],
            'to' => ['required_with:from', 'after_or_equal:from', ...$dateRules],
        ];
        $stationId = $stationAccess->stationId($user);
        if ($stationId === null) {
            $rules['station_id'] = ['required', 'integer', 'exists:stations,id'];
        }
        $filters = $request->validate($rules);
        $stationId ??= (int) $filters['station_id'];
        $station = Station::query()->findOrFail($stationId, ['id', 'name']);
        $from = CarbonImmutable::parse($filters['from'] ?? $filters['date'], self::TIMEZONE);
        $to = CarbonImmutable::parse($filters['to'] ?? $filters['date'], self::TIMEZONE);
        $netAmount = Order::effectiveAmountSql();

        $groups = Order::query()
            ->where('station_id', $stationId)
            ->where('ordered_at', '>=', $from->utc()->toDateTimeString())
            ->where('ordered_at', '<', $to->addDay()->utc()->toDateTimeString())
            ->where('status', '!=', 'VOIDED')
            ->select('transaction_type', 'payment_method', 'status')
            ->selectRaw("COUNT(*) AS transaction_count, SUM(ROUND(({$netAmount}) * 100)) AS cents")
            ->selectRaw('SUM(CASE WHEN discount_amount > 0 THEN 1 ELSE 0 END) AS discount_count')
            ->selectRaw('SUM(CASE WHEN discount_amount > 0 THEN ROUND(discount_amount * 100) ELSE 0 END) AS discount_cents')
            ->groupBy('transaction_type', 'payment_method', 'status')
            ->toBase()->get();

        $counts = $cents = array_fill_keys(array_keys(self::LABELS), 0);
        $discounts = $cents;
        $discountCount = 0;
        foreach ($groups as $group) {
            $key = match (true) {
                $group->transaction_type === 'MISC' && in_array($group->payment_method, ['cash', 'credit'], true) => 'MISC',
                $group->transaction_type === 'SALE' && $group->payment_method === 'cash' => 'CASH_PRODUCT_SALE',
                $group->transaction_type === 'SALE' && $group->payment_method === 'credit' => 'CUSTOMER_RECEIVABLE',
                default => null,
            };
            abort_if($key === null || ! in_array($group->status, ['COMPLETED', 'PARTIALLY_VOIDED'], true), 409,
                'Daily Reading contains transactions with an unsupported type, payment method, or status.');
            $counts[$key] += (int) $group->transaction_count;
            $cents[$key] += (int) $group->cents;
            $discounts[$key] += (int) $group->discount_cents;
            $discountCount += (int) $group->discount_count;
        }

        $categories = [];
        foreach (self::LABELS as $key => $label) {
            $categories[] = [
                'key' => $key,
                'label' => $label,
                'transaction_count' => $counts[$key],
                'amount' => bcdiv((string) $cents[$key], '100', 2),
                'pre_discount_amount' => bcdiv((string) ($cents[$key] + $discounts[$key]), '100', 2),
            ];
        }

        $refunds = RefundReportingService::summary(RefundReportingService::period(
            $from->utc()->toDateTimeString(), $to->addDay()->utc()->toDateTimeString(), $stationId,
        ));

        return response()->json([
            'business_date' => $from->toDateString(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'timezone' => self::TIMEZONE,
            'station' => $station,
            'categories' => $categories,
            'subtotal' => [
                'transaction_count' => array_sum($counts),
                'amount' => bcdiv((string) (array_sum($cents) + array_sum($discounts)), '100', 2),
            ],
            'senior_discounts' => [
                'transaction_count' => $discountCount,
                'amount' => bcdiv((string) array_sum($discounts), '100', 2),
            ],
            'refunds' => ['transaction_count' => $refunds['refund_count'], 'amount' => RefundReportingService::money($refunds['economic'])],
            'total' => [
                'transaction_count' => array_sum($counts),
                'amount' => bcdiv((string) (array_sum($cents) - $refunds['economic']), '100', 2),
            ],
        ]);
    }
}
