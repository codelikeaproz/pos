<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionItem extends Model
{
    protected $table = 'item_delivery_items';

    protected $fillable = ['item_id', 'item_code', 'item_name', 'unit', 'quantity_sent', 'quantity_received', 'receiver_note'];

    protected function casts(): array
    {
        return ['quantity_sent' => 'decimal:2', 'quantity_received' => 'decimal:2'];
    }

    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class, 'item_delivery_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
