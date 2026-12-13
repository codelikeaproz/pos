<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundPayout extends Model
{
    public const UNREMITTED_CASH = 'UNREMITTED_CASH';

    public const ACCOUNTING_REFUND_FUNDS = 'ACCOUNTING_REFUND_FUNDS';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by_id');
    }
}
