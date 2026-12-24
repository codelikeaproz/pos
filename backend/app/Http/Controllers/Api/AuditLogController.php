<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Station;
use App\Models\User;
use App\Services\AuditLogPresentation as Presentation;
use App\Services\AuditLogService;
use App\Services\ReportExportService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class AuditLogController extends Controller
{
    private const EXPORT_LIMIT = 10000;

    public function __construct(private StationAccessService $access) {}

    public function index(Request $request): JsonResponse
    {
        [$scope, $station, $filters] = $this->filters($request);
        $activities = $this->activities($scope, $filters['category'] ?? null);
        $query = $this->matching(clone $scope, $station, $filters, $activities);
        $page = $query->paginate($filters['per_page'] ?? 10);

        return response()->json([
            'data' => $page->getCollection()->map(fn ($row) => Presentation::present($row)),
            'meta' => ['total' => $page->total(), 'current_page' => $page->currentPage(), 'last_page' => $page->lastPage()],
            'activities' => $activities,
            'employees' => $scope->clone()->whereNotNull('user_id')
                ->select([])->selectRaw('user_id as id, MAX(user_name) as name')->groupBy('user_id')->orderBy('name')->orderBy('id')->get(),
            'stations' => $request->user()->role === UserRole::Admin
                ? $scope->clone()->whereNotNull('station_id')->select([])->selectRaw('station_id as id, MAX(station_name) as name')
                    ->groupBy('station_id')->orderBy('name')->orderBy('id')->get()
                : [],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, int $auditLog): JsonResponse
    {
        $row = $this->scope($request->user())->where('id', $auditLog)->first();
        abort_unless($row, 404);

        return response()->json(['data' => Presentation::present($row, true)])->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, ReportExportService $exporter, AuditLogService $audit): BinaryFileResponse
    {
        [$scope, $station, $filters] = $this->filters($request);
        $actor = $request->user();
        $path = null;
        try {
            if (DB::connection()->getDriverName() === 'mysql' && DB::transactionLevel() === 0) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }
            DB::transaction(function () use ($scope, $station, $filters, $actor, $exporter, $audit, &$path) {
                $this->access->recheckActor($actor);
                $query = $this->matching(clone $scope, $station, $filters, $this->activities($scope, $filters['category'] ?? null));
                $count = $query->count();
                if ($count > self::EXPORT_LIMIT) {
                    throw ValidationException::withMessages(['from' => 'More than 10,000 Audit Logs match. Narrow the date range or filters and try again.']);
                }
                $stationModel = $station ? Station::query()->findOrFail($station) : null;
                $path = $exporter->auditLogs($query->lazy(250)->map(fn ($row) => Presentation::present($row, true)), $count, [
                    'from' => $filters['from'],
                    'to' => $filters['to'],
                    'station' => $stationModel?->name ?? 'All Stations',
                    'generatedAt' => now('Asia/Manila')->format('M j, Y g:i A').' (Manila)',
                ]);
                $audit->record(AuditModule::Reports, AuditAction::ExportGenerated, $stationModel, metadata: [
                    'report' => 'AUDIT_LOGS',
                    'from' => $filters['from'],
                    'to' => $filters['to'],
                    'record_count' => $count,
                    'search_applied' => ($filters['search'] ?? '') !== '',
                    'employee_filter_applied' => isset($filters['user_id']),
                    'scope' => $station ? 'STATION' : 'GLOBAL',
                    ...isset($filters['category']) ? ['category_filter' => $filters['category']] : [],
                    ...isset($filters['activity']) ? ['activity_filter' => $filters['activity']] : [],
                ]);
            });
        } catch (Throwable $failure) {
            if ($path !== null) {
                @unlink($path);
            }
            throw $failure;
        }

        return response()->download($path, "audit-logs-{$filters['from']}-{$filters['to']}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend();
    }

    private function scope(User $actor): Builder
    {
        $query = DB::table('audit_logs')->select([
            'id', 'user_id', 'user_name', 'user_role', 'station_id', 'station_name', 'module',
            'action', 'reference_number', 'old_values', 'new_values', 'metadata', 'created_at',
        ]);
        if ($actor->role === UserRole::Admin) {
            return $query;
        }
        $station = $this->access->stationId($actor);

        return $query->where('station_id', $station)
            ->whereNotIn('module', ['CUSTOMER_MANAGEMENT', 'STATION_MANAGEMENT'])
            ->whereNotIn('action', ['STATION_CHANGED', 'LOGIN_FAILED'])
            ->where(fn (Builder $rows) => $rows->whereNull('actor_station_id')->orWhere('actor_station_id', $station))
            ->where(fn (Builder $rows) => $rows->whereNull('metadata->station_ids')->orWhereJsonLength('metadata->station_ids', 1)
                ->whereJsonContains('metadata->station_ids', $station))
            ->where(fn (Builder $rows) => $rows->whereNull('metadata->origin_station_id')->orWhere('metadata->origin_station_id', $station))
            ->where(fn (Builder $rows) => $rows->whereNull('metadata->shortcut_station_id')->orWhere('metadata->shortcut_station_id', $station))
            ->where(fn (Builder $rows) => $rows->whereNull('old_values->station_id')->orWhere('old_values->station_id', $station))
            ->where(fn (Builder $rows) => $rows->whereNull('new_values->station_id')->orWhere('new_values->station_id', $station));
    }

    private function filters(Request $request): array
    {
        $actor = $request->user();
        $scope = $this->scope($actor);
        $today = CarbonImmutable::today('Asia/Manila')->toDateString();
        $request->mergeIfMissing(['from' => $today, 'to' => $today]);
        $filters = $request->validate([
            'from' => ['required', 'date_format:Y-m-d', 'after_or_equal:1970-01-01', 'before_or_equal:9998-12-31'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:9998-12-31'],
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(Presentation::CATEGORIES)],
            'activity' => ['nullable', 'string', 'regex:/\A[A-Z_]+:[A-Z_]+(?::(?:CASH|CREDIT|AUDIT_LOGS|OTHER))?\z/D', 'max:90'],
            'station_id' => ['nullable', 'integer', 'min:1'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            'per_page' => ['sometimes', 'integer', Rule::in([10, 20, 50, 100])],
        ]);

        $requested = isset($filters['station_id']) ? (int) $filters['station_id'] : null;
        if ($actor->role === UserRole::Manager && $requested !== null) {
            $this->access->authorize($actor, $requested);
        }

        return [$scope, $this->access->stationId($actor, $requested), $filters];
    }

    private function matching(Builder $query, ?int $station, array $filters, array $activities): Builder
    {
        return $query->where('created_at', '>=', CarbonImmutable::parse($filters['from'], 'Asia/Manila')->utc())
            ->where('created_at', '<', CarbonImmutable::parse($filters['to'], 'Asia/Manila')->addDay()->utc())
            ->when($station !== null, fn (Builder $rows) => $rows->where('station_id', $station))
            ->when(isset($filters['user_id']), fn (Builder $rows) => $rows->where('user_id', $filters['user_id']))
            ->when(isset($filters['category']), fn (Builder $rows) => $rows->whereIn('module', $this->modules($filters['category'])))
            ->when(isset($filters['activity']), fn (Builder $rows) => $this->activity($rows, $filters['activity']))
            ->when(($search = trim($filters['search'] ?? '')) !== '', fn (Builder $rows) => $this->search($rows, $search, $activities))
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    private function search(Builder $query, string $search, array $activities): void
    {
        $pattern = '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $query->where(function (Builder $rows) use ($pattern, $search, $activities) {
            foreach (['user_name', 'station_name', 'reference_number'] as $column) {
                $rows->orWhereRaw("LOWER($column) LIKE ? ESCAPE '!'", [$pattern]);
            }
            $grammar = $rows->getGrammar();
            foreach (['old_values->item_code', 'new_values->item_code', 'metadata->item_code', 'metadata->original_or', 'metadata->related_reference'] as $column) {
                $rows->orWhereRaw('LOWER('.$grammar->wrap($column).") LIKE ? ESCAPE '!'", [$pattern]);
            }
            foreach ($activities as $option) {
                if (str_contains(mb_strtolower($option['name']), mb_strtolower($search))) {
                    $rows->orWhere(fn (Builder $activity) => $this->activity($activity, $option['id']));
                }
            }
        });
    }

    private function activities(Builder $scope, ?string $category): array
    {
        $modules = $this->modules($category);
        $events = $scope->clone()->whereIn('module', $modules)->select('module', 'action')->distinct()->get();
        $options = [];
        foreach ($events as $event) {
            if (AuditAction::tryFrom($event->action) === null) {
                continue;
            }
            $id = $event->module.':'.$event->action;
            $variants = match ($id) {
                'POS:COMPLETED' => ['CASH' => 'Cash Sale', 'CREDIT' => 'Credit Sale'],
                'REPORTS:EXPORT_GENERATED' => ['AUDIT_LOGS' => 'Audit Logs Excel Export', 'OTHER' => 'Excel Export Generated'],
                default => [],
            };
            if ($variants === []) {
                $options[] = ['id' => $id, 'name' => Presentation::activity($event->module, $event->action)];

                continue;
            }
            foreach ($variants as $suffix => $label) {
                $variant = "$id:$suffix";
                if ($this->activity(clone $scope, $variant)->exists()) {
                    $options[] = ['id' => $variant, 'name' => $label];
                }
            }
        }
        usort($options, fn ($left, $right) => strcasecmp($left['name'], $right['name']));

        return $options;
    }

    private function activity(Builder $query, string $id): Builder
    {
        [$module, $action, $variant] = array_pad(explode(':', $id), 3, null);
        $query->where('module', $module)->where('action', $action);

        return match ($variant) {
            'CASH', 'CREDIT' => $query->where('new_values->payment_method', strtolower($variant)),
            'AUDIT_LOGS' => $query->where('metadata->report', 'AUDIT_LOGS'),
            'OTHER' => $query->where(fn (Builder $rows) => $rows->whereNull('metadata->report')->orWhere('metadata->report', '!=', 'AUDIT_LOGS')),
            default => $query,
        };
    }

    private function modules(?string $category = null): array
    {
        return array_values(array_map(fn ($module) => $module->value, array_filter(
            AuditModule::cases(), fn ($module) => $category === null || $module->category() === $category,
        )));
    }
}
