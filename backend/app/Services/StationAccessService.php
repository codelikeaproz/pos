<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Sanctum\PersonalAccessToken;

class StationAccessService
{
    public function isStationScoped(User $user): bool
    {
        return $user->role !== UserRole::Admin;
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
            abort_unless($this->stationId($user) === $stationId, 404);
        }
    }

    public function apply(Builder $query, User $user, string $column = 'station_id', ?int $requested = null): Builder
    {
        $stationId = $this->stationId($user, $requested);

        return $stationId ? $query->where($column, $stationId) : $query;
    }

    public function recheckManager(User $actor): void
    {
        if ($actor->role !== UserRole::Manager) {
            return;
        }

        // Hold the assignment stable while allowing concurrent foreign-key checks on the actor.
        $current = User::query()->sharedLock()->findOrFail($actor->id);
        abort_unless($current->role === UserRole::Manager && $current->is_active, 403);
        abort_unless($this->stationId($current) === $actor->station_id, 409, 'Your Station assignment changed. Reload and try again.');
    }

    public function recheckActor(User $actor, ?User $locked = null): User
    {
        $current = $locked ?? User::query()->sharedLock()->findOrFail($actor->id);
        abort_unless($current->is_active && $current->role === $actor->role, 403);
        abort_unless($current->station_id === $actor->station_id, 409, 'Your Station assignment changed. Reload and try again.');

        $session = $actor->currentAccessToken();
        if ($session instanceof PersonalAccessToken && $session->exists) {
            $token = $current->tokens()->sharedLock()->find($session->getKey());
            $expiration = config('sanctum.expiration');
            abort_unless($token && ! $token->expires_at?->isPast()
                && (! $expiration || $token->created_at->gt(now()->subMinutes($expiration))), 401, 'This session is no longer valid.');
        }

        return $current;
    }

    public function authorizeManagedUser(User $actor, User $target): void
    {
        if ($actor->role === UserRole::Manager) {
            $stationId = $this->stationId($actor);
            abort_unless($target->station_id === $stationId
                && in_array($target->role, UserRole::managerSubordinateRoles(), true), 404);
        }
    }
}
