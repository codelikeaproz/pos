<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Station;
use App\Models\User;
use App\Services\StationAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();
        $managerStationId = $this->managerStationId($request);

        $users = User::query()->with('station')
            ->when($request->user()->role === UserRole::Manager, fn ($query) => $query
                ->where('role', UserRole::EndUser->value)->where('station_id', $managerStationId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('station', fn ($stationQuery) => $stationQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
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
            $data['role'] = UserRole::EndUser->value;
            $data['station_id'] = $managerStationId;
        }
        if (in_array($data['role'], [UserRole::Accounting->value, UserRole::Delivery->value], true)) {
            $data['station_id'] = null;
        }
        $user = User::query()->create($data);

        return response()->json([
            'message' => 'Employee created successfully.',
            'user' => (new UserResource($user->load('station')))->resolve(),
        ], 201);
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $this->authorizeManagerTarget($request, $user);

        return response()->json([
            'user' => (new UserResource($user->load('station')))->resolve(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $validatedData = $request->validated();
        $this->authorizeManagerTarget($request, $user);
        if ($request->user()->role === UserRole::Manager) {
            $validatedData['role'] = UserRole::EndUser->value;
            $validatedData['station_id'] = $request->user()->station_id;
        } elseif (in_array($validatedData['role'], [UserRole::Accounting->value, UserRole::Delivery->value], true)) {
            $validatedData['station_id'] = null;
        }

        if (blank($validatedData['password'] ?? null)) {
            unset($validatedData['password']);
        }

        $user = DB::transaction(function () use ($user, $validatedData) {
            $admins = User::query()->where('role', UserRole::Admin->value)->where('is_active', true)->orderBy('id')->lockForUpdate()->get(['id']);
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_active && $locked->role === UserRole::Admin && $validatedData['role'] !== UserRole::Admin->value && $admins->count() === 1) {
                abort(409, 'The system must have at least one administrator.');
            }

            $passwordChanged = filled($validatedData['password'] ?? null);
            $locked->update($validatedData);
            if ($passwordChanged) {
                $locked->tokens()->delete();
            }

            return $locked;
        });

        return response()->json([
            'message' => 'Employee updated successfully.',
            'user' => (new UserResource($user->fresh()->load('station')))->resolve(),
        ]);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $this->authorizeManagerTarget($request, $user);
        $isActive = $request->validate(['is_active' => ['required', 'boolean']])['is_active'];

        if (! $isActive && $request->user()->is($user)) {
            return response()->json([
                'message' => 'You cannot deactivate your own account while signed in.',
            ], 409);
        }

        $user = DB::transaction(function () use ($user, $isActive) {
            $activeAdmins = User::query()->where('role', UserRole::Admin->value)->where('is_active', true)->orderBy('id')->lockForUpdate()->get(['id']);
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (! $isActive && $locked->is_active && $locked->role === UserRole::Admin && $activeAdmins->count() === 1) {
                abort(409, 'The system must have at least one administrator.');
            }

            $locked->update(['is_active' => $isActive]);
            if (! $isActive) {
                $locked->tokens()->delete();
            }

            return $locked;
        });

        return response()->json([
            'message' => $isActive ? 'Employee reactivated successfully.' : 'Employee deactivated successfully.',
            'user' => (new UserResource($user->fresh()->load('station')))->resolve(),
        ]);
    }

    private function authorizeManagerTarget(Request $request, User $user): void
    {
        if ($request->user()->role === UserRole::Manager) {
            $stationId = $this->stationAccess->stationId($request->user());
            abort_unless($user->role === UserRole::EndUser && $user->station_id === $stationId, 404);
        }
    }

    private function managerStationId(Request $request): ?int
    {
        return $request->user()->role === UserRole::Manager
            ? $this->stationAccess->stationId($request->user())
            : null;
    }
}
