<?php

namespace App\Services;

class RefundRequestFingerprint
{
    /**
     * Hash the normalized request intent, before deriving any quantities from mutable eligibility.
     * Quantity fields use integer hundredths.
     *
     * @param  array<int, array{quantity: int, restock_quantity: int}>  $items  Keyed by original Order Item ID.
     */
    public static function forOperation(int $orderId, int $actorId, string $scope, string $reason, array $items): string
    {
        ksort($items, SORT_NUMERIC);
        $lines = [];
        foreach ($items as $id => $item) {
            $lines[] = [$id, $item['quantity'], $item['restock_quantity']];
        }

        return hash('sha256', json_encode(['refund-v1', $orderId, $actorId, $scope, trim($reason), $lines], JSON_THROW_ON_ERROR));
    }
}
