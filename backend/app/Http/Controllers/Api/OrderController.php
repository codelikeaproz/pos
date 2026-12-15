<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderDetailResource;
use App\Http\Resources\OrderHistoryResource;
use App\Models\Customer;
use App\Models\Order;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $this->validateFilters($request);
        $user = $request->user();
        if ($user->role === UserRole::EndUser && ! $user->station_id) {
            return response()->json(['message' => 'This account is not assigned to a station.'], 409);
        }
        $stationId = $this->stationAccess->stationId($user, $validated['station_id'] ?? null);

        return $this->history($request, $validated, $stationId, null, $user->role === UserRole::EndUser ? $user->id : null);
    }

    public function orTransactions(Request $request): JsonResponse
    {
        $validated = $this->validateFilters($request);

        return $this->history($request, $validated, $this->stationAccess->stationId($request->user(), $validated['station_id'] ?? null));
    }

    public function miscOrders(Request $request): JsonResponse
    {
        $validated = $this->validateFilters($request);

        return $this->history($request, $validated, $this->stationAccess->stationId($request->user(), $validated['station_id'] ?? null), 'MISC');
    }

    public function miscOrder(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->transaction_type === 'MISC', 404);

        return $this->detail($request, $order);
    }

    public function posOrTransactions(Request $request): JsonResponse
    {
        $validated = $this->validateFilters($request);
        $user = $request->user();
        if (! $user->station_id || ! $user->station) {
            return response()->json(['message' => 'This account is not assigned to a station.'], 409);
        }

        return $this->history($request, $validated, $user->station_id, null, $user->role === UserRole::EndUser ? $user->id : null);
    }

    /** @return array<string, mixed> */
    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
            'search' => ['nullable', 'string', 'max:100'],
            'customer_sort' => ['nullable', 'in:asc,desc'],
        ]);
    }

    /** @param array<string, mixed> $validated */
    private function history(Request $request, array $validated, ?int $stationId, ?string $transactionType = null, ?int $cashierId = null): JsonResponse
    {
        $search = $request->string('search')->trim()->toString();
        $orders = Order::query()->with(['station', 'cashier', 'customer'])->withSum('itemVoids', 'amount')
            ->when($stationId !== null, fn ($query) => $query->where('station_id', $stationId))
            ->when($cashierId !== null, fn ($query) => $query->where('cashier_id', $cashierId))
            ->when($transactionType !== null, fn ($query) => $query->where('transaction_type', $transactionType))
            ->when($search !== '', fn ($query) => $query->where(fn ($searchQuery) => $searchQuery
                ->where('or_number', 'like', "%{$search}%")
                ->orWhere('order_number', 'like', "%{$search}%")
                ->orWhere('misc_reference_number', 'like', "%{$search}%")
                ->orWhere('misc_payer_name', 'like', "%{$search}%")
                ->orWhere('misc_description', 'like', "%{$search}%")
                ->orWhereHas('customer', fn ($customer) => $customer->where('employee_number', 'like', "%{$search}%")->orWhere('first_name', 'like', "%{$search}%")->orWhere('middle_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%"))
                ->orWhereHas('cashier', fn ($cashier) => $cashier->where('name', 'like', "%{$search}%"))
                ->orWhereHas('station', fn ($station) => $station->where('name', 'like', "%{$search}%"))))
            ->when(isset($validated['from_date']), fn ($query) => $query->where('ordered_at', '>=',
                CarbonImmutable::parse($validated['from_date'], 'Asia/Manila')->startOfDay()->utc()->toDateTimeString()))
            ->when(isset($validated['to_date']), fn ($query) => $query->where('ordered_at', '<',
                CarbonImmutable::parse($validated['to_date'], 'Asia/Manila')->addDay()->startOfDay()->utc()->toDateTimeString()))
            ->when(isset($validated['customer_sort']), fn ($query) => $query->orderBy(
                Customer::query()->select('first_name')->whereColumn('customers.id', 'orders.customer_id'),
                $validated['customer_sort']
            ));

        $dateRange = $this->matchingDateRange($orders, 'ordered_at');
        $page = $orders->orderByDesc('ordered_at')->orderByDesc('id')->paginate($this->pageSize($request))->withQueryString();

        return OrderHistoryResource::collection($page)->additional(['meta' => ['date_range' => $dateRange]])->response();
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if ($user->role === UserRole::EndUser && ! $user->station_id) {
            return response()->json(['message' => 'This account is not assigned to a station.'], 409);
        }
        $this->stationAccess->stationId($user);
        if ($user->role === UserRole::EndUser && ($order->station_id !== $user->station_id || $order->cashier_id !== $user->id)) {
            abort(404);
        }
        $this->stationAccess->authorize($user, $order->station_id);

        return response()->json(['order' => (new OrderDetailResource($this->loadDetail($order)))->resolve($request)]);
    }

    public function orTransaction(Request $request, Order $order): JsonResponse
    {
        return $this->detail($request, $order);
    }

    public function posOrTransaction(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (! $user->station_id || ! $user->station) {
            return response()->json(['message' => 'This account is not assigned to a station.'], 409);
        }
        if ($order->station_id !== $user->station_id || ($user->role === UserRole::EndUser && $order->cashier_id !== $user->id)) {
            abort(404);
        }

        return $this->detail($request, $order);
    }

    private function detail(Request $request, Order $order): JsonResponse
    {
        $this->stationAccess->stationId($request->user());
        $this->stationAccess->authorize($request->user(), $order->station_id);

        return response()->json(['order' => (new OrderDetailResource($this->loadDetail($order)))->resolve($request)]);
    }

    private function loadDetail(Order $order): Order
    {
        return $order->load(['station', 'cashier', 'customer', 'voidedBy', 'orderItems.voids.voidedBy'])->loadSum('itemVoids', 'amount');
    }
}
