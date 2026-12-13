<?php

namespace App\Services;

use InvalidArgumentException;

class RefundDraftCalculator
{
    public function __construct(private RefundEligibilityService $eligibility) {}

    /**
     * Calculate a draft from an eligibility snapshot. The result is neither
     * authorization nor a durable quote and must be recalculated under locks before use.
     *
     * @param  list<array{order_item_id: int, quantity?: string, restock_quantity?: string}>  $items
     */
    public function calculate(array $review, string $scope, array $items): array
    {
        if ($review['payment_method'] !== 'cash') {
            throw new InvalidArgumentException(RefundPostingService::CASH_ONLY_MESSAGE);
        }
        if (! $review['technical_eligible']) {
            throw new InvalidArgumentException('This Order has no technically eligible refund quantity.');
        }
        if (! in_array($scope, ['FULL', 'PARTIAL'], true) || ($scope === 'PARTIAL' && $items === [])) {
            throw new InvalidArgumentException('Select items for a partial refund or use full scope for all remaining items.');
        }

        if ($scope === 'FULL') {
            $dispositions = [];
            foreach ($items as $item) {
                $id = $item['order_item_id'];
                if (($review['lines'][$id]['remaining_quantity'] ?? 0) <= 0 || isset($dispositions[$id])) {
                    throw new InvalidArgumentException('Each restock line must identify a different Order Item with remaining quantity.');
                }
                $dispositions[$id] = $item['restock_quantity'];
            }
            $items = [];
            foreach ($review['lines'] as $id => $line) {
                if ($line['remaining_quantity'] > 0) {
                    $items[] = [
                        'order_item_id' => $id, 'quantity' => bcdiv((string) $line['remaining_quantity'], '100', 2),
                        'restock_quantity' => $dispositions[$id] ?? '0.00',
                    ];
                }
            }
        }

        $lines = [];
        $net = 0;
        foreach ($items as $item) {
            $id = $item['order_item_id'];
            if (! isset($review['lines'][$id]) || isset($lines[$id])) {
                throw new InvalidArgumentException('Each selected Order Item must belong to the Order and appear only once.');
            }
            $historical = $review['lines'][$id];
            $amounts = $this->eligibility->previewLine($historical, $item['quantity']);
            $restock = $item['restock_quantity'] ?? '0.00';
            if (preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $restock) !== 1 || bccomp($restock, $item['quantity'], 2) > 0) {
                throw new InvalidArgumentException('Restock quantity must be nonnegative and cannot exceed the refunded quantity.');
            }

            $lines[$id] = [
                'order_item_id' => $id,
                'refunded_quantity' => bcadd($item['quantity'], '0', 2),
                'restock_quantity' => bcadd($restock, '0', 2),
                'item_code_snapshot' => $historical['item_code'],
                'item_name_snapshot' => $historical['item_name'],
                'unit_snapshot' => $historical['unit'],
                'historical_unit_price_cents' => $historical['historical_unit_price_cents'],
            ] + $amounts;
            $net += $amounts['net_cents'];
        }

        if ($net > $review['remaining_cents']) {
            throw new InvalidArgumentException('Refund amount exceeds the eligible charge.');
        }
        ksort($lines, SORT_NUMERIC);

        return [
            'lines' => array_values($lines),
            'refund_cents' => $net,
            'remaining_economic_cents' => $review['remaining_cents'] - $net,
            'receivable_cents' => 0,
            'cash_component_cents' => $net,
            'policy_blocks' => $review['policy_blocks'],
        ];
    }
}
