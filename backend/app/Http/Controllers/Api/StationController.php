<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStationRequest;
use App\Http\Requests\UpdateStationRequest;
use App\Http\Resources\StationResource;
use App\Models\AuditLog;
use App\Models\Station;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StationController extends Controller
{
    public function __construct(private AuditLogService $audit, private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $searchTerm = $request->string('search')->trim()->toString();

        $stations = Station::query()
            ->withCount('users')
            ->when($searchTerm !== '', function ($query) use ($searchTerm) {
                $query->where(function ($searchQuery) use ($searchTerm) {
                    $searchQuery
                        ->where('name', 'like', "%{$searchTerm}%")
                        ->orWhere('location', 'like', "%{$searchTerm}%")
                        ->orWhere('description', 'like', "%{$searchTerm}%");
                });
            })
            ->orderBy('name')
            ->paginate($this->pageSize($request))
            ->withQueryString();

        return StationResource::collection($stations)->response();
    }

    public function store(StoreStationRequest $request): JsonResponse
    {
        $station = DB::transaction(function () use ($request) {
            $actor = $this->stationAccess->recheckActor($request->user());
            $station = Station::query()->create($request->validated())->refresh();
            // Keep the historical Station identity without creating a deletion-restricting reference.
            $this->audit->record(AuditModule::StationManagement, AuditAction::Created,
                entityType: AuditEntity::Station, entityId: $station->id, newValues: $station->only(['name', 'location']),
                metadata: ['description_changed' => filled($station->description)],
                eventKey: 'station:'.$station->id.':created', actorSnapshot: $actor);

            return $station;
        });

        return response()->json([
            'message' => 'Station added successfully.',
            'station' => (new StationResource($station->loadCount('users')))->resolve(),
        ], 201);
    }

    public function show(Station $station): JsonResponse
    {
        return response()->json([
            'station' => (new StationResource($station->loadCount('users')))->resolve(),
        ]);
    }

    public function update(UpdateStationRequest $request, Station $station): JsonResponse
    {
        $station = DB::transaction(function () use ($request, $station) {
            $actor = $this->stationAccess->recheckActor($request->user());
            $station = Station::query()->lockForUpdate()->findOrFail($station->id);
            $before = $station->only(['name', 'location']);
            $station->fill($request->validated());
            if ($station->isDirty()) {
                $descriptionChanged = $station->isDirty('description');
                $station->save();
                $this->audit->record(AuditModule::StationManagement, AuditAction::Updated,
                    entityType: AuditEntity::Station, entityId: $station->id, oldValues: $before,
                    newValues: $station->refresh()->only(['name', 'location']), metadata: ['description_changed' => $descriptionChanged],
                    actorSnapshot: $actor);
            }

            return $station;
        });

        return response()->json([
            'message' => 'Station updated successfully.',
            'station' => (new StationResource($station->fresh()->loadCount('users')))->resolve(),
        ]);
    }

    public function destroy(Request $request, Station $station): JsonResponse
    {
        return DB::transaction(function () use ($request, $station) {
            $actor = $this->stationAccess->recheckActor($request->user());
            $station = Station::query()->lockForUpdate()->findOrFail($station->id);
            if ($station->users()->exists()) {
                return response()->json(['message' => 'This station is assigned to an account and cannot be deleted.'], 409);
            }
            if ($station->stationItems()->exists()) {
                return response()->json(['message' => 'This station has inventory assignments and cannot be deleted.'], 409);
            }
            if (AuditLog::query()->where('station_id', $station->id)->orWhere('actor_station_id', $station->id)->exists()) {
                return response()->json(['message' => 'This station has audit history and cannot be deleted.'], 409);
            }

            $this->audit->record(AuditModule::StationManagement, AuditAction::Deleted,
                entityType: AuditEntity::Station, entityId: $station->id, oldValues: $station->only(['name', 'location']),
                eventKey: 'station:'.$station->id.':deleted', actorSnapshot: $actor);
            $station->delete();

            return response()->json(['message' => 'Station deleted successfully.']);
        });
    }
}
