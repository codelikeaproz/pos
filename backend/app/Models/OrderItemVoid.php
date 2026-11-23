<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemVoid extends Model
{
    protected $fillable = ['order_id', 'order_item_id', 'quantity', 'amount', 'reason', 'voided_by_id', 'voided_at'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'amount' => 'decimal:2', 'voided_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by_id');
    }
}
