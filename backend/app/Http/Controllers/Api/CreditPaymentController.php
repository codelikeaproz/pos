<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCreditPaymentRequest;
use App\Http\Resources\CreditMonitoringResource;
use App\Models\CreditPayment;
use App\Models\Customer;
use App\Models\Order;
use App\Services\AuditLogService;
use App\Services\StationAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreditPaymentController extends Controller
{
    public function store(StoreCreditPaymentRequest $request, Order $order, StationAccessService $stationAccess): JsonResponse
    {
        $stationAccess->stationId($request->user());
        $stationAccess->authorize($request->user(), $order->station_id);
        abort_unless($order->payment_method === 'credit', 404);

        $order = DB::transaction(function () use ($request, $order, $stationAccess) {
            $stationAccess->recheckManager($request->user());

            // Use the same Customer lock as Credit checkout before changing available credit.
            if ($order->customer_id !== null) {
                Customer::query()->whereKey($order->customer_id)->lockForUpdate()->firstOrFail();
            }
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $stationAccess->authorize($request->user(), $locked->station_id);
            abort_unless($locked->payment_method === 'credit', 404);
            abort_if($locked->status === 'VOIDED', 409, 'A voided Credit Order has no collectible balance.');
            $locked->loadSum('itemVoids', 'amount');
            $paid = $this->cents((string) $locked->creditPayments()->sum('amount'));
            $outstanding = $this->cents($locked->creditCharge()) - $paid;
            $amount = $this->cents($request->validated('amount'));
            if ($amount > $outstanding) {
                abort(409, 'Payment exceeds the outstanding balance of ₱'.number_format($outstanding / 100, 2).'.');
            }

            $payment = CreditPayment::query()->create([
                'payment_number' => 'PENDING-'.Str::uuid(),
                'order_id' => $locked->id,
                'amount' => $request->validated('amount'),
                'paid_at' => CarbonImmutable::parse($request->validated('paid_at'), 'Asia/Manila')->utc(),
                'description' => $request->validated('description'),
                'recorded_by_id' => $request->user()->id,
            ]);
            $payment->update(['payment_number' => 'PAY'.$payment->paid_at->setTimezone('Asia/Manila')->format('Ymd').str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);
            app(AuditLogService::class)->record(
                AuditModule::CreditMonitoring, AuditAction::PaymentRecorded, $locked->station,
                AuditEntity::CreditPayment, $payment->id, $payment->payment_number,
                oldValues: $this->auditBalance($paid, $outstanding),
                newValues: $this->auditBalance($paid + $amount, $outstanding - $amount) + ['amount' => $payment->amount],
                metadata: array_filter(['order_id' => $locked->id, 'original_or' => app(AuditLogService::class)->historicalReference($locked->or_number),
                    'cashier_id' => $locked->cashier_id, 'customer_id' => $locked->customer_id], fn ($value) => $value !== null),
                eventKey: 'payment:'.$payment->id,
            );

            return $locked;
        });

        $order->load(['customer', 'station', 'cashier', 'creditPayments.recordedBy'])->loadSum('creditPayments', 'amount')->loadSum('itemVoids', 'amount')
            ->loadSum('refunds as receivable_adjustment', 'receivable_adjustment_amount');

        return response()->json(['message' => 'Credit payment recorded successfully.', 'order' => (new CreditMonitoringResource($order))->resolve($request)], 201);
    }

    private function auditBalance(int $paid, int $outstanding): array
    {
        return [
            'total_paid' => bcdiv((string) $paid, '100', 2),
            'outstanding_amount' => bcdiv((string) $outstanding, '100', 2),
            'status' => $paid === 0 ? 'UNPAID' : ($outstanding === 0 ? 'PAID' : 'PARTIALLY_PAID'),
        ];
    }

    private function cents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
