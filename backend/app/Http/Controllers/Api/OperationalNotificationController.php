<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ItemDelivery;
use App\Models\OperationalNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OperationalNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $notifications = OperationalNotification::query()->where('recipient_user_id', $request->user()->id)
            ->orderByDesc('created_at')->paginate($this->pageSize($request));
        $items = collect($notifications->items());
        $deliveryStatuses = ItemDelivery::query()
            ->whereIn('id', $items->where('related_entity_type', 'item_delivery')->pluck('related_entity_id'))
            ->pluck('status', 'id');

        return response()->json([
            'data' => $items->map(function (OperationalNotification $notification) use ($deliveryStatuses) {
                return [...$notification->toArray(), 'delivery_status' => $notification->related_entity_type === 'item_delivery' ? $deliveryStatuses->get($notification->related_entity_id) : null];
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
