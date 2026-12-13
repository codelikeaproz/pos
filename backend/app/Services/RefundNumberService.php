<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;
use OverflowException;

class RefundNumberService
{
    public function next(CarbonInterface $occurredAt): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Allocate refund numbers inside the finalization transaction.');
        }

        $date = $occurredAt->copy()->setTimezone('Asia/Manila')->toDateString();
        DB::table('refund_sequences')->upsert(
            ['sequence_date' => $date, 'last_number' => 1],
            ['sequence_date'],
            ['last_number' => DB::raw('refund_sequences.last_number + 1')],
        );
        $number = (int) DB::table('refund_sequences')->where('sequence_date', $date)->lockForUpdate()->value('last_number');

        if ($number > 999999) {
            throw new OverflowException('The Manila refund sequence is exhausted for this day.');
        }

        return sprintf('REF-%s-%06d', str_replace('-', '', $date), $number);
    }
}
