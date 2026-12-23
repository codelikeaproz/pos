<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Order;
use App\Models\Price;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\OfficialReceiptNumberService;
use App\Services\StationAccessService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosCheckoutController extends Controller
{
    public function __construct(private readonly StationAccessService $stationAccess) {}

    public function store(CheckoutOrderRequest $request, OfficialReceiptNumberService $receiptNumbers): JsonResponse
    {
        $user = $request->user()->loadMissing('station');
        if (! $user->station_id || ! $user->station) {
            return response()->json(['message' => 'This account is not assigned to a station.'], 409);
        }

        $order = $this->checkout($user, $request->validated('items'), $request->validated('paymentMethod'), $request->validated('transactionType', 'SALE'), $request->validated('miscReferenceNumber'), $request->validated('miscPayerName'), $request->validated('miscDescription'), $request->validated('cashReceived'), $request->validated('customerId'), $request->validated('customerCount'), $request->validated('seniorCount'), $request->validated('seniorName'), $request->validated('seniorIdNumber'), $receiptNumbers);

        return response()->json([
            'message' => $request->validated('paymentMethod') === 'cash' ? 'Payment completed successfully.' : 'Credit order completed successfully.',
            'order' => (new OrderResource($order))->resolve($request),
        ], 201);
    }

    /** @param array<int, array{itemId: int, quantity: string, expectedUnitPrice: string}> $requestedItems */
    private function checkout(User $cashier, array $requestedItems, string $paymentMethod, string $transactionType, ?string $miscReferenceNumber, ?string $miscPayerName, ?string $miscDescription, ?string $cashReceived, ?int $customerId, ?int $customerCount, ?int $seniorCount, ?string $seniorName, ?string $seniorIdNumber, OfficialReceiptNumberService $receiptNumbers): Order
    {
        return DB::transaction(function () use ($cashier, $requestedItems, $paymentMethod, $transactionType, $miscReferenceNumber, $miscPayerName, $miscDescription, $cashReceived, $customerId, $customerCount, $seniorCount, $seniorName, $seniorIdNumber, $receiptNumbers) {
            $this->stationAccess->recheckManager($cashier);
            $customer = $customerId ? Customer::query()->lockForUpdate()->find($customerId) : null;
            if ($paymentMethod === 'credit' && ! $customer) {
                throw ValidationException::withMessages(['customerId' => ['Select a valid Customer for Credit / Utang.']]);
            }
            if ($paymentMethod === 'credit' && ! $customer->is_active) {
                throw ValidationException::withMessages(['customerId' => ['This Customer is inactive and cannot make a new Credit purchase.']]);
            }
            Station::query()->whereKey($cashier->station_id)->sharedLock()->firstOrFail();
            $requests = collect($requestedItems)->keyBy('itemId');
            $stationItems = StationItem::query()
                ->where('station_id', $cashier->station_id)
                ->whereIn('item_id', $requests->keys()->sort()->values())
                ->orderBy('item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('item_id');

            // The Item row is the activation synchronization point even when no
            // Price exists yet. Checkout and Price activation lock in this order.
            $items = Item::query()->whereIn('id', $stationItems->keys())
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($stationItems as $stationItem) {
                $stationItem->setRelation('item', $items->get($stationItem->item_id));
            }
            $activePrices = Price::query()->whereIn('item_id', $stationItems->keys())
                ->where('station_id', $cashier->station_id)->where('is_active', true)->orderBy('item_id')->lockForUpdate()
                ->get()->groupBy('item_id');

            $lines = [];
            $totalCents = 0;
            $changedPrices = [];

            foreach ($requests as $itemId => $requestLine) {
                $stationItem = $stationItems->get($itemId);
                if (! $stationItem) {
                    throw ValidationException::withMessages(['items' => ['An item is no longer available at this station.']]);
                }

                if (! $stationItem->item->is_active || $stationItem->item->approval_status !== Item::APPROVAL_APPROVED) {
                    throw ValidationException::withMessages(['items' => ['An inactive item cannot be sold.']]);
                }

                $quantityCents = $this->parseFixed($requestLine['quantity'], 2);
                $availableCents = $this->parseFixed($stationItem->quantity, 2);
                if ($quantityCents > $availableCents) {
                    throw ValidationException::withMessages([
                        'items' => ["Only {$stationItem->quantity} units of {$stationItem->item->name} are available at this station."],
                    ]);
                }

                $itemPrices = $activePrices->get($itemId, collect());
                if ($itemPrices->count() !== 1 || $this->parseFixed($itemPrices->first()->amount, 2) <= 0) {
                    throw ValidationException::withMessages(['items' => ['An item has no valid active price. Refresh the cart before payment.']]);
                }
                $priceCents = $this->parseFixed($itemPrices->first()->amount, 2);
                if ($priceCents !== $this->parseFixed($requestLine['expectedUnitPrice'], 2)) {
                    $changedPrices[] = ['itemId' => (int) $itemId, 'price' => $itemPrices->first()->amount];
                }
                if ($quantityCents !== 0 && $priceCents > intdiv(PHP_INT_MAX, $quantityCents)) {
                    throw ValidationException::withMessages(['items' => ['The calculated order amount is too large.']]);
                }
                $subtotalCents = intdiv(($priceCents * $quantityCents) + 50, 100);
                $totalCents += $subtotalCents;
                if ($totalCents > 999999999999) {
                    throw ValidationException::withMessages(['items' => ['The calculated order total is too large.']]);
                }

                $lines[] = compact('stationItem', 'quantityCents', 'priceCents', 'subtotalCents');
            }

            if ($changedPrices !== []) {
                throw new HttpResponseException(response()->json([
                    'message' => 'One or more item prices changed. Please review the cart and press Pay again.',
                    'currentPrices' => $changedPrices,
                ], 409));
            }

            $subtotalCents = $totalCents;
            $discountCents = 0;
            if ($customerCount !== null && $seniorCount !== null) {
                $denominator = $customerCount * 5;
                $discountCents = min(intdiv(($subtotalCents * $seniorCount) + intdiv($denominator, 2), $denominator), $subtotalCents);
            }
            $finalTotalCents = $subtotalCents - $discountCents;

            if ($paymentMethod === 'credit') {
                $creditSales = $this->parseFixed((string) $customer->orders()->where('payment_method', 'credit')
                    ->selectRaw('COALESCE(SUM('.Order::creditChargeSql().'), 0) AS amount')->value('amount'), 2);
                $payments = $this->parseFixed((string) $customer->creditPayments()->sum('amount'), 2);
                $available = max($this->parseFixed($customer->credit_limit, 2) - max($creditSales - $payments, 0), 0);
                if ($finalTotalCents > $available) {
                    throw ValidationException::withMessages(['customerId' => ['Credit limit exceeded. Available credit is ₱'.number_format($available / 100, 2).'.']]);
                }
            }

            $cashCents = $paymentMethod === 'cash' ? $this->parseFixed($cashReceived, 2) : null;
            if ($cashCents !== null && $cashCents < $finalTotalCents) {
                throw ValidationException::withMessages(['cashReceived' => ['Cash received is less than the order total.']]);
            }

            $order = Order::query()->create([
                'order_number' => 'PENDING-'.Str::uuid(),
                'ordered_at' => now(),
                'station_id' => $cashier->station_id,
                'cashier_id' => $cashier->id,
                'customer_id' => $customer?->id,
                'payment_method' => $paymentMethod,
                'transaction_type' => $transactionType,
                'misc_reference_number' => $transactionType === 'MISC' ? trim((string) $miscReferenceNumber) : null,
                'misc_payer_name' => $transactionType === 'MISC' ? trim((string) $miscPayerName) : null,
                'misc_description' => $transactionType === 'MISC' && filled($miscDescription) ? trim($miscDescription) : null,
                'status' => 'COMPLETED',
                'customer_count' => $customerCount,
                'senior_count' => $seniorCount,
                'senior_name' => $seniorName,
                'senior_id_number' => $seniorIdNumber,
                'subtotal_amount' => $this->formatFixed($subtotalCents, 2),
                'discount_amount' => $this->formatFixed($discountCents, 2),
                'tax_status_snapshot' => 'NON_VAT',
                'vat_rate_snapshot' => null,
                'vat_exempt_sales' => $this->formatFixed($finalTotalCents, 2),
                'total_amount' => $this->formatFixed($finalTotalCents, 2),
                'cash_received' => $cashCents === null ? null : $this->formatFixed($cashCents, 2),
                'change_amount' => $cashCents === null ? null : $this->formatFixed($cashCents - $finalTotalCents, 2),
            ]);
            $order->forceFill(['order_number' => 'ORD'.$order->ordered_at->setTimezone('Asia/Manila')->format('Ymd').str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)])->save();
            $order->forceFill(['or_number' => $receiptNumbers->next($order->ordered_at)])->save();

            foreach ($lines as $line) {
                $stationItem = $line['stationItem'];
                $orderItem = $order->orderItems()->create([
                    'item_id' => $stationItem->item_id,
                    'item_code' => $stationItem->item->item_code,
                    'item_name' => $stationItem->item->name,
                    'unit' => $stationItem->item->units_backup,
                    'quantity' => $this->formatFixed($line['quantityCents'], 2),
                    'unit_price' => $this->formatFixed($line['priceCents'], 2),
                    'subtotal' => $this->formatFixed($line['subtotalCents'], 2),
                ]);
                $stationItem->update([
                    'quantity' => $this->formatFixed($this->parseFixed($stationItem->quantity, 2) - $line['quantityCents'], 2),
                ]);
                InventoryMovement::query()->create([
                    'station_item_id' => $stationItem->id,
                    'item_id' => $stationItem->item_id,
                    'order_item_id' => $orderItem->id,
                    'quantity_change' => '-'.$this->formatFixed($line['quantityCents'], 2),
                    'type' => 'SALE',
                    'reference_type' => 'order_item',
                    'reference_id' => $orderItem->id,
                    'actor_id' => $cashier->id,
                ]);
            }

            $order->load(['station', 'cashier', 'customer', 'orderItems']);
            $values = [
                'status' => $order->status, 'payment_method' => $paymentMethod, 'transaction_type' => $transactionType,
                'subtotal_amount' => $order->subtotal_amount, 'discount_amount' => $order->discount_amount,
                'total_amount' => $order->total_amount, 'senior_count' => $seniorCount ?? 0, 'customer_count' => $customerCount ?? 0,
                'line_count' => count($lines),
            ];
            if ($paymentMethod === 'credit') {
                $values['outstanding_amount'] = $order->total_amount;
            } else {
                $values['cash_received'] = $order->cash_received;
                $values['change_amount'] = $order->change_amount;
            }
            $metadata = $customer ? ['customer_id' => $customer->id] : [];
            if ($transactionType === 'MISC') {
                $metadata['has_business_reference'] = filled($order->misc_reference_number);
            }
            app(AuditLogService::class)->record(
                $transactionType === 'MISC' ? AuditModule::MiscOrders : AuditModule::Pos, AuditAction::Completed,
                $order->station, AuditEntity::Order, $order->id, $order->or_number,
                newValues: $values, metadata: $metadata, eventKey: 'sale:'.$order->id,
            );

            return $order;
        });
    }

    private function parseFixed(string $value, int $scale): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $whole * (10 ** $scale)) + (int) str_pad($fraction, $scale, '0');
    }

    private function formatFixed(int $value, int $scale): string
    {
        $factor = 10 ** $scale;

        return intdiv($value, $factor).'.'.str_pad((string) ($value % $factor), $scale, '0', STR_PAD_LEFT);
    }
}
