<?php

use App\Models\InventoryMovement;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\RefundPayout;
use App\Models\User;
use App\Services\RefundEligibilityService;
use App\Services\RefundReportingService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('testing') || DB::connection()->getDriverName() !== 'mysql'
    || ! preg_match('/^pos_finance_probe_[a-f0-9]{32}$/D', DB::connection()->getDatabaseName())) {
    throw new RuntimeException('Use a disposable pos_finance_probe_ MySQL database.');
}

$result = RefundReportingService::snapshot(function (): array {
    $auditActor = User::query()->where('role', 'admin')->where('is_active', true)->firstOrFail();
    $eligibility = app(RefundEligibilityService::class);
    $anomalies = [];
    $counts = [
        'orders' => 0, 'refunds' => 0, 'refund_items' => 0, 'payouts' => 0, 'confirmed_payouts' => 0,
        'restock_movements' => InventoryMovement::query()->where('type', 'REFUND_RESTOCK')->count(),
    ];
    foreach (['refund_number', 'idempotency_key'] as $field) {
        if (Refund::query()->select($field)->groupBy($field)->havingRaw('COUNT(*) > 1')->exists()) {
            $anomalies[] = 'duplicate '.$field;
        }
    }
    if (RefundPayout::query()->whereNotNull('confirmation_key')->select('confirmation_key')->groupBy('confirmation_key')->havingRaw('COUNT(*) > 1')->exists()) {
        $anomalies[] = 'duplicate payout confirmation identity';
    }

    $auditedOrders = [];
    $seenMovements = [];
    foreach (Refund::query()->with(['order', 'payout', 'refundItems.restockMovement.stationItem'])->lazyById(100) as $refund) {
        $counts['refunds']++;
        $label = 'Refund '.$refund->id;
        $order = $refund->order;
        if (! $order || $order->station_id !== $refund->station_id || $order->status === 'VOIDED') {
            $anomalies[] = $label.' invalid original Order/Station';
        } elseif (! isset($auditedOrders[$order->id])) {
            $auditedOrders[$order->id] = true;
            try {
                $eligibility->evaluate($auditActor, $order->id);
            } catch (DomainException|InvalidArgumentException) {
                $anomalies[] = 'Order '.$order->id.' does not reconcile';
            }
        }
        $cash = bccomp($refund->cash_refund_amount, '0', 2) > 0;
        $payout = $refund->payout;
        if ($cash !== ($payout !== null)) {
            $anomalies[] = $label.' missing or unexpected payout';
        }
        if ($payout) {
            $counts['payouts']++;
            $confirmed = $payout->paid_at !== null;
            $counts['confirmed_payouts'] += (int) $confirmed;
            if (($confirmed && (! $payout->paid_by_id || ! trim($payout->handover_reference ?? '') || ! $payout->confirmation_key))
                || (! $confirmed && ($payout->paid_by_id || $payout->handover_reference !== null || $payout->confirmation_key))) {
                $anomalies[] = $label.' inconsistent payout confirmation';
            }
            if ($order && $payout->funding_source === RefundPayout::UNREMITTED_CASH
                && $order->remitted_at && (! $confirmed || $order->remitted_at->lt($payout->paid_at))) {
                $anomalies[] = $label.' unremitted cash obligation overlaps completed remittance';
            }
        }

        foreach ($refund->refundItems as $line) {
            $counts['refund_items']++;
            $movement = $line->restockMovement;
            $positiveRestock = bccomp($line->restock_quantity, '0', 2) > 0;
            if ($positiveRestock !== ($movement !== null)) {
                $anomalies[] = 'Refund Item '.$line->id.' missing or unexpected restock';
            }
            if ($movement) {
                $seenMovements[$movement->id] = true;
                if ($movement->quantity_change !== $line->restock_quantity || $movement->reference_type !== 'refund_item'
                    || (int) $movement->reference_id !== $line->id || $movement->order_item_id !== $line->order_item_id
                    || $movement->actor_id !== $refund->processed_by_id || $movement->stationItem?->station_id !== $refund->station_id) {
                    $anomalies[] = 'Refund Item '.$line->id.' inconsistent restock movement';
                }
            }
        }
    }
    $counts['orders'] = count($auditedOrders);
    if (count($seenMovements) !== $counts['restock_movements']) {
        $anomalies[] = 'unmatched or duplicate restoration movements';
    }
    if (RefundItem::query()->count() !== $counts['refund_items'] || RefundPayout::query()->count() !== $counts['payouts']) {
        $anomalies[] = 'unmatched Refund Item or payout rows';
    }

    return compact('counts', 'anomalies');
});
echo json_encode($result, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT).PHP_EOL;
exit($result['counts']['refunds'] > 0 && $result['anomalies'] === [] ? 0 : 1);
