<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Throwable;

class AuthController extends Controller
{
    public function __construct(private AuditLogService $audit, private StationAccessService $stationAccess) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $session = DB::transaction(function () use ($credentials) {
            $user = User::query()->where('email', $credentials['email'])->lockForUpdate()->first();
            if (! $user || ! $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
                return null;
            }

            $token = $user->createToken('pos-desktop')->plainTextToken;
            $this->audit->record(AuditModule::Authentication, AuditAction::LoggedIn, $user->station,
                AuditEntity::User, $user->id, actorSnapshot: $user);

            return ['user' => (new UserResource($user))->resolve(), 'token' => $token];
        });

        if ($session === null) {
            // Bound anonymous audit volume even when requests rotate submitted email addresses.
            RateLimiter::attempt('audit:anonymous-sign-in', 60, function () {
                try {
                    $this->audit->record(AuditModule::Authentication, AuditAction::LoginFailed);
                } catch (Throwable) {
                    Log::warning('A rejected sign-in could not be audited.');
                }
            }, 60);

            throw ValidationException::withMessages(['email' => ['Invalid credentials.']]);
        }

        return response()->json(['message' => 'Login successful.', ...$session]);
    }

    public function logout(Request $request): JsonResponse
    {
        $actor = $request->user();
        $token = $actor->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $terminated = DB::transaction(function () use ($actor, $token) {
                $current = User::query()->lockForUpdate()->findOrFail($actor->id);
                $current->load('station');

                return $current->tokens()->whereKey($token->getKey())->delete() > 0 ? $current : null;
            });
            if ($terminated !== null) {
                $this->audit->recordAuthenticationTermination(AuditAction::LoggedOut, $terminated);
            }
        }

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function currentUser(Request $request): JsonResponse
    {
        return response()->json([
            'user' => (new UserResource($request->user()->load('station')))->resolve(),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $actor = $request->user();
        $validated = $request->validated();
        $passwordChanged = filled($validated['password'] ?? null);
        if (! $passwordChanged) {
            unset($validated['password']);
        }

        [$user, $auditFailure] = DB::transaction(function () use ($actor, $validated, $passwordChanged) {
            $user = User::query()->lockForUpdate()->findOrFail($actor->id);
            $this->stationAccess->recheckActor($actor, $user);
            $before = $this->audit->accountValues($user);
            $snapshot = clone $user;
            $user->fill($validated);
            if (! $user->isDirty()) {
                return [$user, null];
            }

            $emailChanged = $user->isDirty('email');
            $failure = $this->audit->accountMutation($user, $passwordChanged, fn () => $user->save(),
                function (int $revoked) use ($user, $before, $snapshot, $passwordChanged, $emailChanged) {
                    $user->refresh();
                    $this->audit->record(AuditModule::Profile,
                        $passwordChanged ? AuditAction::PasswordChanged : AuditAction::Updated,
                        $user->station, AuditEntity::User, $user->id, oldValues: $before,
                        newValues: $this->audit->accountValues($user),
                        metadata: ['password_changed' => $passwordChanged, 'email_changed' => $emailChanged, 'sessions_revoked' => $revoked],
                        actorSnapshot: $snapshot);
                });

            return [$user, $failure];
        });
        if ($auditFailure !== null) {
            throw $auditFailure;
        }

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => (new UserResource($user->load('station')))->resolve(),
        ]);
    }
}
