<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Production extends Model
{
    protected $table = 'item_deliveries';

    public const STATUS_DRAFT = 'DRAFT';

    public const STATUS_PENDING_CONFIRMATION = 'PENDING_CONFIRMATION';

    public const STATUS_CONFIRMED = 'CONFIRMED';

    public const STATUS_CONFIRMED_WITH_VARIANCE = 'CONFIRMED_WITH_VARIANCE';

    protected $fillable = ['delivery_number', 'status', 'station_id', 'delivered_by_id', 'received_by_id', 'sender_note', 'receiver_note', 'delivered_at', 'submitted_at', 'received_at', 'production_date'];

    protected function casts(): array
    {
        return ['delivered_at' => 'datetime', 'submitted_at' => 'datetime', 'received_at' => 'datetime', 'taken_over_at' => 'datetime', 'draft_revision' => 'integer'];
    }

    public function getStatusAttribute(string $value): string
    {
        return match ($value) {
            'PENDING_RECEIPT' => self::STATUS_PENDING_CONFIRMATION,
            'RECEIVED' => self::STATUS_CONFIRMED,
            'RECEIVED_WITH_VARIANCE' => self::STATUS_CONFIRMED_WITH_VARIANCE,
            default => $value,
        };
    }

    /** @return list<string> */
    public static function storageStatuses(string $status): array
    {
        return match ($status) {
            self::STATUS_PENDING_CONFIRMATION => [self::STATUS_PENDING_CONFIRMATION, 'PENDING_RECEIPT'],
            self::STATUS_CONFIRMED => [self::STATUS_CONFIRMED, 'RECEIVED'],
            self::STATUS_CONFIRMED_WITH_VARIANCE => [self::STATUS_CONFIRMED_WITH_VARIANCE, 'RECEIVED_WITH_VARIANCE'],
            default => [$status],
        };
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_id')->withDefault(['name' => 'Awaiting confirmation']);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProductionItem::class, 'item_delivery_id');
    }
}
