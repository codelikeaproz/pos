<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RefundItem extends Model
{
    public $timestamps = false;

    public function restockMovement(): HasOne
    {
        return $this->hasOne(InventoryMovement::class, 'reference_id')
            ->where('reference_type', 'refund_item')->where('type', 'REFUND_RESTOCK');
    }

    protected function casts(): array
    {
        return [
            'refunded_quantity' => 'decimal:2',
            'historical_unit_price' => 'decimal:2',
            'gross_refund_amount' => 'decimal:2',
            'allocated_discount_amount' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'restock_quantity' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
