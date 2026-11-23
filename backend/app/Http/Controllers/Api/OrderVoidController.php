<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoidOrderItemRequest;
use App\Http\Requests\VoidOrderItemsRequest;
use App\Http\Requests\VoidOrderRequest;
use App\Http\Resources\OrderDetailResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderVoidService;
use Illuminate\Http\JsonResponse;

class OrderVoidController extends Controller
{
    public function full(VoidOrderRequest $request, Order $order, OrderVoidService $voids): JsonResponse
    {
        $order = $voids->full($order, $request->user(), $request->validated('reason'));

        return response()->json(['message' => 'Transaction voided and inventory restored.', 'order' => (new OrderDetailResource($order))->resolve($request)]);
    }

    public function item(VoidOrderItemRequest $request, Order $order, OrderItem $orderItem, OrderVoidService $voids): JsonResponse
    {
        $order = $voids->item($order, $orderItem, $request->user(), $request->validated('quantity'), $request->validated('reason'));

        return response()->json(['message' => 'Item quantity voided and inventory restored.', 'order' => (new OrderDetailResource($order))->resolve($request)]);
    }

    public function items(VoidOrderItemsRequest $request, Order $order, OrderVoidService $voids): JsonResponse
    {
        $order = $voids->items($order, $request->user(), $request->validated('items'), $request->validated('reason'));

        return response()->json(['message' => 'Selected item quantities voided and inventory restored.', 'order' => (new OrderDetailResource($order))->resolve($request)]);
    }
}
