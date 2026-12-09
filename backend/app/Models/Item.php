<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Item extends Model
{
    public const APPROVAL_PENDING = 'PENDING';

    public const APPROVAL_APPROVED = 'APPROVED';

    protected $attributes = ['is_active' => true];

    /** @var list<string> */
    protected $fillable = [
        'item_code',
        'name',
        'units_backup',
        'unit',
        'reorder_point',
        'is_active',
        'approval_status',
        'created_by_id',
        'requested_by_station_id',
        'approved_by_id',
        'approved_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'reorder_point' => 'decimal:2',
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public static function uppercase(string $value): string
    {
        return mb_strtoupper($value, 'UTF-8');
    }

    protected function itemCode(): Attribute
    {
        return Attribute::make(set: self::uppercase(...));
    }

    protected function name(): Attribute
    {
        return Attribute::make(set: self::uppercase(...));
    }

    protected function unitsBackup(): Attribute
    {
        return Attribute::make(set: self::uppercase(...));
    }

    public function scopeAvailableForProduction(Builder $query, ?User $recorder = null): Builder
    {
        return $query->where('is_active', true)->where(function (Builder $eligible) use ($recorder) {
            $eligible->where('approval_status', self::APPROVAL_APPROVED);
            if ($recorder !== null) {
                $eligible->orWhere(fn (Builder $pending) => $pending->where('approval_status', self::APPROVAL_PENDING)
                    ->where('created_by_id', $recorder->id)->where('requested_by_station_id', $recorder->station_id));
            }
        });
    }

    public function canEditInProduction(User $recorder): bool
    {
        return $this->is_active
            && $recorder->station_id !== null
            && $this->created_by_id === $recorder->id
            && $this->requested_by_station_id === $recorder->station_id
            && ($this->approval_status === self::APPROVAL_PENDING
                || ($this->approval_status === self::APPROVAL_APPROVED && $this->approved_by_id === null && $this->approved_at === null));
    }

    public function isLowStock(string $quantity): bool
    {
        return (float) $quantity > 0 && (float) $quantity <= (float) $this->reorder_point;
    }

    public function stationItems(): HasMany
    {
        return $this->hasMany(StationItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function productionItems(): HasMany
    {
        return $this->hasMany(ProductionItem::class, 'item_id');
    }

    public function spoilageItems(): HasMany
    {
        return $this->hasMany(SpoilageItem::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    public function activePriceAmountForStation(int $stationId): string
    {
        $active = $this->prices()->where('station_id', $stationId)->where('is_active', true)->limit(2)->get();
        if ($active->count() !== 1) {
            throw new LogicException("Item {$this->id} must have exactly one active price at Station {$stationId}.");
        }

        return $active->first()->amount;
    }
}
