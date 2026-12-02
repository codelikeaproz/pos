<?php

namespace App\Http\Controllers\Api;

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
            ->orderByDesc('created_at')->paginate($this->pageSize($request));
        $items = collect($notifications->items());
        $productionIds = $items->whereIn('related_entity_type', ['production', 'item_delivery'])->pluck('related_entity_id');
        $productionStatuses = Production::query()
            ->whereIn('id', $productionIds)
            ->pluck('status', 'id');

        return response()->json([
            'data' => $items->map(function (OperationalNotification $notification) use ($productionStatuses) {
                return [...$notification->toArray(), 'production_status' => in_array($notification->related_entity_type, ['production', 'item_delivery'], true) ? $productionStatuses->get($notification->related_entity_id) : null];
            })->values(),
            'meta' => ['current_page' => $notifications->currentPage(), 'last_page' => $notifications->lastPage(), 'total' => $notifications->total()],
            'unread' => OperationalNotification::query()->where('recipient_user_id', $request->user()->id)->whereNull('read_at')->count(),
        ]);
    }

    public function read(Request $request, OperationalNotification $notification): JsonResponse
    {
        abort_unless($notification->recipient_user_id === $request->user()->id, 404);
        $notification->update(['read_at' => $notification->read_at ?? now()]);

        return response()->json(['message' => 'Notification marked as read.', 'notification' => $notification->fresh()]);
    }
}
