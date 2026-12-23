<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Station;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private StationAccessService $stationAccess, private AuditLogService $audit) {}

    public function index(Request $request): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();
        $managerStationId = $this->managerStationId($request);
        $filters = $request->validate([
            'status_sort' => ['nullable', 'in:asc,desc'],
            'role' => ['nullable', Rule::enum(UserRole::class)->only($this->manageableRoles($request))],
            'status' => ['nullable', 'in:active,inactive'],
        ]);
        $statusSort = $filters['status_sort'] ?? null;

        $users = User::query()->with('station')
            ->when($managerStationId !== null, fn ($query) => $query
                ->where('station_id', $managerStationId)->whereIn('role', UserRole::managerSubordinateRoles()))
            ->when(isset($filters['role']), fn ($query) => $query->where('role', $filters['role']))
            ->when(isset($filters['status']), fn ($query) => $query->where('is_active', $filters['status'] === 'active'))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('station', fn ($stationQuery) => $stationQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($statusSort, fn ($query) => $query->orderBy('is_active', $statusSort === 'asc' ? 'desc' : 'asc'))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($this->pageSize($request))
            ->withQueryString();

        $activeAdminIds = $request->user()->role === UserRole::Admin
            ? User::query()->where('role', UserRole::Admin->value)->where('is_active', true)->limit(2)->pluck('id')
            : collect();

        return UserResource::collection($users)
            ->additional(['protected_admin_id' => $activeAdminIds->count() === 1 ? $activeAdminIds->first() : null])
            ->response();
    }

    public function options(Request $request): JsonResponse
    {
        $managerStationId = $this->managerStationId($request);

        return response()->json([
            'roles' => array_column($this->manageableRoles($request), 'value'),
            'stations' => $request->user()->role === UserRole::Manager
                ? Station::query()->whereKey($managerStationId)->get(['id', 'name'])
                : Station::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $managerStationId = $this->managerStationId($request);
        if ($request->user()->role === UserRole::Manager) {
            $data['station_id'] = $managerStationId;
        }
        $user = DB::transaction(function () use ($request, $data) {
            $actor = $this->stationAccess->recheckActor($request->user());
            $user = User::query()->create($data)->refresh();
            $this->audit->record(AuditModule::UserManagement, AuditAction::Created, $user->station,
                AuditEntity::User, $user->id, newValues: $this->audit->accountValues($user),
                eventKey: 'user:'.$user->id.':created', actorSnapshot: $actor);

            return $user;
        });

        return response()->json([
            'message' => 'Employee created successfully.',
            'user' => (new UserResource($user->refresh()->load('station')))->resolve(),
        ], 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->stationAccess->authorizeManagedUser($request->user(), $user);

        return response()->json([
            'user' => (new UserResource($user->load('station')))->resolve(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $validatedData = $request->validated();
        if ($request->user()->role === UserRole::Manager) {
            $validatedData['station_id'] = $request->user()->station_id;
        }

        if (blank($validatedData['password'] ?? null)) {
            unset($validatedData['password']);
        }

        [$user, $auditFailure] = DB::transaction(function () use ($request, $user, $validatedData) {
            $admins = User::query()->where('role', UserRole::Admin->value)->where('is_active', true)->orderBy('id')->lockForUpdate()->get(['id']);
            $actor = $this->stationAccess->recheckActor($request->user())->load('station');
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->stationAccess->authorizeManagedUser($request->user(), $locked);
            if ($locked->is_active && $locked->role === UserRole::Admin && $validatedData['role'] !== UserRole::Admin->value && $admins->count() === 1) {
                abort(409, 'The system must have at least one administrator.');
            }

            $before = $this->audit->accountValues($locked);
            $locked->fill($validatedData);
            if (! $locked->isDirty()) {
                return [$locked, null];
            }

            $passwordChanged = $locked->isDirty('password');
            $emailChanged = $locked->isDirty('email');
            $action = match (true) {
                $locked->isDirty('role') => AuditAction::RoleChanged,
                $locked->isDirty('station_id') => AuditAction::StationChanged,
                $passwordChanged => $actor->is($locked) ? AuditAction::PasswordChanged : AuditAction::PasswordReset,
                default => AuditAction::Updated,
            };
            $revoke = $locked->isDirty(['role', 'station_id', 'password']);
            $failure = $this->audit->accountMutation($locked, $revoke, fn () => $locked->save(),
                function (int $revoked) use ($actor, $locked, $action, $before, $passwordChanged, $emailChanged) {
                    $locked->refresh()->load('station');
                    $this->audit->record(AuditModule::UserManagement, $action, $locked->station, AuditEntity::User, $locked->id,
                        oldValues: $before, newValues: $this->audit->accountValues($locked),
                        metadata: ['password_changed' => $passwordChanged, 'email_changed' => $emailChanged, 'sessions_revoked' => $revoked],
                        actorSnapshot: $actor);
                });

            return [$locked, $failure];
        });
        if ($auditFailure !== null) {
            throw $auditFailure;
        }

        return response()->json([
            'message' => 'Employee updated successfully.',
            'user' => (new UserResource($user->fresh()->load('station')))->resolve(),
        ]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $this->stationAccess->authorizeManagedUser($request->user(), $user);
        $isActive = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];

        if (! $isActive && $request->user()->is($user)) {
            return response()->json([
                'message' => 'You cannot deactivate your own account while signed in.',
            ], 409);
        }

        [$user, $auditFailure] = DB::transaction(function () use ($request, $user, $isActive) {
            $activeAdmins = User::query()->where('role', UserRole::Admin->value)->where('is_active', true)->orderBy('id')->lockForUpdate()->get(['id']);
            $actor = $this->stationAccess->recheckActor($request->user())->load('station');
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->stationAccess->authorizeManagedUser($request->user(), $locked);
            if (! $isActive && $locked->is_active && $locked->role === UserRole::Admin && $activeAdmins->count() === 1) {
                abort(409, 'The system must have at least one administrator.');
            }

            $before = $this->audit->accountValues($locked);
            $changed = $locked->is_active !== (bool) $isActive;
            $failure = $this->audit->accountMutation($locked, ! $isActive, fn () => $locked->update(['is_active' => $isActive]),
                function (int $revoked) use ($actor, $locked, $changed, $before, $isActive) {
                    if (! $changed && $revoked === 0) {
                        return;
                    }
                    $this->audit->record(AuditModule::UserManagement, $isActive ? AuditAction::Activated : AuditAction::Deactivated,
                        $locked->station, AuditEntity::User, $locked->id, oldValues: $before,
                        newValues: $this->audit->accountValues($locked->refresh()), metadata: ['sessions_revoked' => $revoked],
                        actorSnapshot: $actor);
                });

            return [$locked, $failure];
        });
        if ($auditFailure !== null) {
            throw $auditFailure;
        }

        return response()->json([
            'message' => $isActive ? 'Employee reactivated successfully.' : 'Employee deactivated successfully.',
            'user' => (new UserResource($user->fresh()->load('station')))->resolve(),
        ]);
    }

    /** @return list<UserRole> */
    private function manageableRoles(Request $request): array
    {
        return $request->user()->role === UserRole::Manager ? UserRole::managerSubordinateRoles() : UserRole::cases();
    }

    private function managerStationId(Request $request): ?int
    {
        return $request->user()->role === UserRole::Manager
            ? $this->stationAccess->stationId($request->user())
            : null;
    }
}
