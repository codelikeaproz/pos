<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\Order;
use App\Services\StationAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function __construct(private StationAccessService $stationAccess) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($validated['search'] ?? '');
        $stationId = $this->balanceStation($request);
        $posLookup = $request->routeIs('pos.customers');
        $customers = $this->withBalances($posLookup ? null : $stationId)
            ->when($posLookup || $request->user()->role === UserRole::EndUser, fn ($query) => $query->where('is_active', true))
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->where('employee_number', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('middle_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")))
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate($this->pageSize($request))->withQueryString();

        return CustomerResource::collection($customers)->response();
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $this->balanceStation($request);
        $customer = DB::transaction(function () use ($request) {
            $this->stationAccess->recheckManager($request->user());

            return Customer::query()->create($request->validated() + ['credit_limit' => '500.00']);
        });

        return response()->json(['message' => 'Customer added successfully.', 'customer' => (new CustomerResource($customer))->resolve($request)], 201);
    }

    public function update(StoreCustomerRequest $request, Customer $customer): JsonResponse
    {
        $stationId = $this->balanceStation($request);
        DB::transaction(function () use ($request, $customer) {
            $this->stationAccess->recheckManager($request->user());
            Customer::query()->lockForUpdate()->findOrFail($customer->id)->update($request->validated());
        });

        return response()->json(['message' => 'Customer updated successfully.', 'customer' => (new CustomerResource($this->withBalances($stationId)->findOrFail($customer->id)))->resolve($request)]);
    }

    public function updateStatus(Request $request, Customer $customer): JsonResponse
    {
        $stationId = $this->balanceStation($request);
        $status = $request->validate(['is_active' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $customer, $status) {
            $this->stationAccess->recheckManager($request->user());
            $customer->update($status);
        });

        return response()->json(['message' => $customer->is_active ? 'Customer reactivated successfully.' : 'Customer deactivated successfully.', 'customer' => (new CustomerResource($this->withBalances($stationId)->findOrFail($customer->id)))->resolve($request)]);
    }

    private function balanceStation(Request $request): ?int
    {
        return in_array($request->user()->role, [UserRole::Manager, UserRole::Accounting], true)
            ? $this->stationAccess->stationId($request->user())
            : null;
    }

    private function withBalances(?int $stationId): Builder
    {
        return Customer::query()->select('customers.*')->selectSub(function ($query) use ($stationId) {
            $query->from('orders')->selectRaw('COALESCE(SUM('.Order::creditChargeSql().'), 0)')
                ->whereColumn('orders.customer_id', 'customers.id')->where('payment_method', 'credit')
                ->when($stationId !== null, fn ($order) => $order->where('orders.station_id', $stationId));
        }, 'credit_orders_sum_total_amount')->selectSub(function ($query) use ($stationId) {
            $query->from('orders')->selectRaw('COALESCE(SUM('.Order::receivableAdjustmentSql().'), 0)')
                ->whereColumn('orders.customer_id', 'customers.id')->where('payment_method', 'credit')
                ->when($stationId !== null, fn ($order) => $order->where('orders.station_id', $stationId));
        }, 'credit_refund_reductions')->withSum([
            'creditPayments' => fn ($query) => $query->when($stationId !== null, fn ($payment) => $payment->where('orders.station_id', $stationId)),
        ], 'amount');
    }
}
