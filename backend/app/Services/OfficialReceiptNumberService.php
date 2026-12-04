<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OfficialReceiptNumberService
{
    public function next(CarbonInterface $occurredAt): string
    {
        $sequenceDate = $occurredAt->copy()->setTimezone('Asia/Manila')->toDateString();
        // Increment under the checkout transaction's write lock to avoid competing lock upgrades.
        DB::table('official_receipt_sequences')->upsert(
            ['sequence_date' => $sequenceDate, 'last_number' => 1],
            ['sequence_date'],
            ['last_number' => DB::raw('official_receipt_sequences.last_number + 1')],
        );
        $next = DB::table('official_receipt_sequences')->where('sequence_date', $sequenceDate)->value('last_number');

        return 'OR#'.str_replace('-', '', $sequenceDate).str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
