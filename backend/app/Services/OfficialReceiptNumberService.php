<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class OfficialReceiptNumberService
{
    public function next(CarbonInterface $occurredAt): string
    {
        $sequenceDate = $occurredAt->copy()->setTimezone('Asia/Manila')->toDateString();
        DB::table('official_receipt_sequences')->insertOrIgnore(['sequence_date' => $sequenceDate, 'last_number' => 0]);
        $sequence = DB::table('official_receipt_sequences')->where('sequence_date', $sequenceDate)->lockForUpdate()->first();
        $next = $sequence->last_number + 1;
        DB::table('official_receipt_sequences')->where('sequence_date', $sequenceDate)->update(['last_number' => $next]);

        return 'OR#'.str_replace('-', '', $sequenceDate).str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }
}
