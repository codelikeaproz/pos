<?php

namespace App\Models;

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
        'pos_shortcut',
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
            'pos_shortcut' => 'integer',
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
        ];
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
