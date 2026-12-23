<?php

namespace App\Models;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'module' => AuditModule::class,
            'action' => AuditAction::class,
            'entity_type' => AuditEntity::class,
            'old_values' => 'array',
            'new_values' => 'array',
            'metadata' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function actorStation(): BelongsTo
    {
        return $this->belongsTo(Station::class, 'actor_station_id');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    protected function performUpdate(Builder $query): bool
    {
        throw new LogicException('Audit logs are append-only.');
    }

    protected function incrementOrDecrement($column, $amount, $extra, $method): never
    {
        throw new LogicException('Audit logs are append-only.');
    }

    public function delete()
    {
        throw new LogicException('Audit logs are append-only.');
    }
}
