<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class StationAccessService
{
    public function isStationScoped(User $user): bool
    {
        return in_array($user->role, [UserRole::Manager, UserRole::EndUser], true);
    }

    public function stationId(User $user, ?int $requested = null): ?int
    {
        if (! $this->isStationScoped($user)) {
            return $requested;
        }

        abort_unless($user->station_id, 409, 'This account is not assigned to a Station.');

        return (int) $user->station_id;
    }

    public function authorize(User $user, int $stationId): void
    {
        if ($this->isStationScoped($user)) {
            abort_unless((int) $user->station_id === $stationId, 404);
        }
    }

    public function apply(Builder $query, User $user, string $column = 'station_id', ?int $requested = null): Builder
    {
        $stationId = $this->stationId($user, $requested);

        return $stationId ? $query->where($column, $stationId) : $query;
    }
}
