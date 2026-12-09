<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\OperationalNotification;
use App\Models\Production;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperationalNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = OperationalNotification::query()->where('recipient_user_id', $request->user()->id)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate($this->pageSize($request));
        $items = collect($notifications->items());
        $productionIds = $items->whereIn('related_entity_type', ['production', 'item_delivery'])->pluck('related_entity_id');
        $user = $request->user();
        $productions = Production::query()
            ->whereIn('id', $productionIds)
            ->where('station_id', $user->station_id)
            ->when($user->role === UserRole::Production, fn ($query) => $query->where('delivered_by_id', $user->id))
            ->when($user->role === UserRole::Costing, fn ($query) => $query->where('status', '!=', Production::STATUS_DRAFT))
            ->when($user->role === UserRole::Manager, fn ($query) => $query->where(fn ($rows) => $rows
                ->where('status', '!=', Production::STATUS_DRAFT)->orWhere('delivered_by_id', $user->id)))
            ->get(['id', 'status'])->keyBy('id');

        return response()->json([
            'data' => $items->map(function (OperationalNotification $notification) use ($productions) {
                $isProduction = in_array($notification->related_entity_type, ['production', 'item_delivery'], true);
                $production = $isProduction ? $productions->get($notification->related_entity_id) : null;
                $data = $notification->toArray();
                if ($isProduction && ! $production) {
                    $data['title'] = 'Production record unavailable';
                    $data['message'] = 'This record is no longer available to your account.';
                    $data['related_entity_id'] = null;
                }

                return [...$data, 'production_status' => $production?->status];
            })->values(),
            'meta' => ['current_page' => $notifications->currentPage(), 'last_page' => $notifications->lastPage(), 'total' => $notifications->total()],
            'unread' => OperationalNotification::query()->where('recipient_user_id', $request->user()->id)->whereNull('read_at')->count(),
        ]);
    }

    public function read(Request $request, OperationalNotification $notification): JsonResponse
    {
        abort_unless($notification->recipient_user_id === $request->user()->id, 404);
        OperationalNotification::query()->whereKey($notification->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'Notification marked as read.']);
    }

    public function readAll(Request $request): JsonResponse
    {
        OperationalNotification::query()->where('recipient_user_id', $request->user()->id)
            ->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['message' => 'Notifications marked as read.']);
    }
}
