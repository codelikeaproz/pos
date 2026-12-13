<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'name',
        'location',
        'description',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function stationItems(): HasMany
    {
        return $this->hasMany(StationItem::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function spoilages(): HasMany
    {
        return $this->hasMany(Spoilage::class);
    }
}
