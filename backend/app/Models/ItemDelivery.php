<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemDelivery extends Model
{
    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_PENDING_RECEIPT = 'PENDING_RECEIPT';

    public const STATUS_RECEIVED = 'RECEIVED';

    public const STATUS_RECEIVED_WITH_VARIANCE = 'RECEIVED_WITH_VARIANCE';

    public const STATUS_CANCELLED = 'CANCELLED';

    protected $fillable = ['delivery_number', 'status', 'station_id', 'delivered_by_id', 'received_by_id', 'sender_note', 'receiver_note', 'delivered_at', 'submitted_at', 'received_at'];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime', 'submitted_at' => 'datetime', 'received_at' => 'datetime'];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function deliveredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_id')->withDefault(['name' => 'Awaiting receipt']);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ItemDeliveryItem::class);
    }
}
