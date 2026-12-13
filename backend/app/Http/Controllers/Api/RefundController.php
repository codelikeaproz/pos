<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRefundRequest;
use App\Http\Resources\RefundResource;
use App\Models\Order;
use App\Models\Refund;
use App\Models\User;
use App\Services\RefundEligibilityService;
use App\Services\RefundPostingService;
use App\Services\RefundReportingService;
use App\Services\StationAccessService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

class RefundController extends Controller
{
    private const ORDER_FIELDS = 'order:id,or_number,order_number,ordered_at,payment_method,transaction_type,misc_reference_number';

    private const DETAIL_RELATIONS = ['refundItems.restockMovement', 'payout.paidBy:id,name', 'station:id,name', 'processor:id,name', self::ORDER_FIELDS];

    public function eligibility(Request $request, Order $order, RefundEligibilityService $eligibility): JsonResponse
    {
        try {
            $result = $eligibility->evaluate($request->user(), $order->id);
        } catch (DomainException|InvalidArgumentException) {
            abort(409, 'The historical Order amounts or quantities require review.');
        }

        $lines = [];
        foreach ($result['lines'] as $id => $line) {
            $lines[] = ['order_item_id' => $id] + $line;
        }
        $result['lines'] = $lines;
        $result['debt_only_available_cents'] = 0;
        $result['cash_testing_available_cents'] = 0;
        $result['accounting_funded_testing_available_cents'] = 0;
        $result['restock_testing_enabled'] = false;
        $canProcess = in_array($request->user()->role, [UserRole::Admin, UserRole::Manager], true);
        $reason = match (true) {
            $order->payment_method !== 'cash' => 'cash_only',
            $order->remitted_at !== null => 'remitted',
            ! $canProcess => 'unauthorized',
            $order->status === 'VOIDED' => 'fully_voided',
            $result['refund_status'] === 'FULLY_REFUNDED' => 'fully_refunded',
            ! RefundPostingService::supportsCashOrder($order) => 'unsupported_order',
            ! $result['technical_eligible'] || $result['remaining_cents'] <= 0 => 'no_remaining_quantity',
            ! RefundPostingService::cashTestingEnabled() => 'processing_disabled',
            default => null,
        };
        $result['can_post'] = $reason === null;
        $result['posting_block'] = $reason;
        $result['posting_message'] = match ($reason) {
            'cash_only' => RefundPostingService::CASH_ONLY_MESSAGE,
            'remitted' => RefundPostingService::REMITTED_MESSAGE,
            'unauthorized' => 'This role can review Refund history only.',
            'fully_voided' => 'Fully voided transactions are ineligible.',
            'fully_refunded', 'no_remaining_quantity' => 'No refund quantity remains.',
            'unsupported_order' => 'The original Order is outside the enabled Refund scope.',
            'processing_disabled' => 'Refund posting is unavailable for this transaction.',
            default => null,
        };
        if ($reason === null) {
            $result['cash_testing_available_cents'] = $result['remaining_cents'];
            $result['policy_blocks'] = array_values(array_diff($result['policy_blocks'], ['processing_disabled']));
            $result['restock_testing_enabled'] = RefundPostingService::completeEligibilityTestingEnabled();
        }
        if ($result['restock_testing_enabled']) {
            $items = $order->orderItems()->with('item')->get()->keyBy('id');
            foreach ($result['lines'] as &$line) {
                $item = $items[$line['order_item_id']];
                $line['restock_block'] = RefundPostingService::restockBlock($item, $item->item);
            }
            unset($line);
        }

        return response()->json(['data' => $result]);
    }

    public function preview(StoreRefundRequest $request, Order $order, RefundPostingService $refunds): JsonResponse
    {
        return response()->json(['data' => $refunds->preview($request->user(), $order, $request->validated())]);
    }

    public function store(StoreRefundRequest $request, Order $order, RefundPostingService $refunds): JsonResponse
    {
        [$refund, $created] = $refunds->post($request->user(), $order, $request->validated());

        return (new RefundResource($refund->load(self::DETAIL_RELATIONS)))->response()->setStatusCode($created ? 201 : 200);
    }

    public function confirmPayout(Request $request, Refund $refund, RefundPostingService $refunds, StationAccessService $stationAccess): RefundResource
    {
        $this->authorizeHistory($request->user(), $refund->order, $stationAccess);
        abort_unless(RefundPostingService::cashTestingEnabled() || RefundPostingService::accountingFundedTestingEnabled(), 404);
        $data = $request->validate([
            'idempotency_key' => ['required', 'uuid'],
            'handover_reference' => ['required', 'string', 'max:120'],
        ]);
        $refund = $refunds->confirmPayout($request->user(), $refund, $data['idempotency_key'], $data['handover_reference']);

        return new RefundResource($refund->load(self::DETAIL_RELATIONS));
    }

    public function index(Request $request, Order $order, StationAccessService $stationAccess): AnonymousResourceCollection
    {
        $this->authorizeHistory($request->user(), $order, $stationAccess);

        return RefundResource::collection($order->refunds()
            ->where('station_id', $order->station_id)
            ->with(['payout.paidBy:id,name', 'station:id,name', 'processor:id,name', self::ORDER_FIELDS])
            ->latest('refunded_at')->orderByDesc('id')->paginate(10));
    }

    public function pendingPayouts(Request $request, StationAccessService $stationAccess): AnonymousResourceCollection
    {
        $validation = ['search' => ['nullable', 'string', 'max:100']];
        if (! $stationAccess->isStationScoped($request->user())) {
            $validation['station_id'] = ['nullable', 'integer', 'exists:stations,id'];
        }
        $data = $request->validate($validation);
        $stationId = $stationAccess->stationId($request->user(), isset($data['station_id']) ? (int) $data['station_id'] : null);
        $search = trim($data['search'] ?? '');

        return RefundResource::collection(RefundReportingService::pending($stationId)
            ->with(['payout.paidBy:id,name', 'station:id,name', 'processor:id,name', 'order.cashier:id,name'])
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->where('refund_number', 'like', "%{$search}%")
                ->orWhereHas('order', fn ($order) => $order->where('or_number', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")->orWhere('misc_reference_number', 'like', "%{$search}%"))))
            ->oldest('refunded_at')->orderBy('id')->paginate(10)->withQueryString());
    }

    public function show(Request $request, Refund $refund, StationAccessService $stationAccess): RefundResource
    {
        $order = $refund->order;
        $this->authorizeHistory($request->user(), $order, $stationAccess);
        abort_unless($refund->station_id === $order->station_id, 404);
        abort_if($refund->refundItems()->whereHas('orderItem', fn ($line) => $line->where('order_id', '!=', $order->id))->exists(), 409, 'The Refund references inconsistent Order items.');

        return new RefundResource($refund->load(self::DETAIL_RELATIONS));
    }

    private function authorizeHistory(User $actor, Order $order, StationAccessService $stationAccess): void
    {
        abort_unless($actor->is_active, 403);
        $stationAccess->authorize($actor, $order->station_id);
        abort_if($actor->role === UserRole::EndUser && $order->cashier_id !== $actor->id, 404);
    }
}
