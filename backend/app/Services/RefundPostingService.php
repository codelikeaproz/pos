<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Models\InventoryMovement;
use App\Models\Item;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Refund;
use App\Models\RefundItem;
use App\Models\RefundPayout;
use App\Models\Station;
use App\Models\StationItem;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;

class RefundPostingService
{
    public const CASH_ONLY_MESSAGE = 'Refunds are available for Cash transactions only.';

    public const REMITTED_MESSAGE = 'This transaction has already been remitted. Refunds are only allowed before remittance.';

    private const PREVIEW_LIFETIME_SECONDS = 600;

    public function __construct(
        private StationAccessService $stationAccess,
        private RefundEligibilityService $eligibility,
        private RefundDraftCalculator $calculator,
        private RefundNumberService $numbers,
    ) {}

    public static function supportsCashOrder(Order $order): bool
    {
        return $order->payment_method === 'cash' && self::supportsOrderShape($order, self::completeEligibilityTestingEnabled());
    }

    private static function supportsOrderShape(Order $order, bool $complete): bool
    {
        $discounted = bccomp($order->discount_amount, '0', 2) > 0;

        return in_array($order->transaction_type, $complete ? ['SALE', 'MISC'] : ['SALE'], true)
            && in_array($order->status, $complete && ! $discounted && $order->transaction_type === 'SALE'
                ? ['COMPLETED', 'PARTIALLY_VOIDED'] : ['COMPLETED'], true)
            && ($complete || ! $discounted);
    }

    public static function cashTestingEnabled(): bool
    {
        return app()->environment('testing') && config('refunds.cash_before_remittance_testing');
    }

    public static function accountingFundedTestingEnabled(): bool
    {
        return app()->environment('testing') && config('refunds.accounting_funded_testing');
    }

    public static function completeEligibilityTestingEnabled(): bool
    {
        return app()->environment('testing') && config('refunds.complete_eligibility_testing');
    }

    public function preview(User $actor, Order $order, array $request): array
    {
        abort_unless($actor->is_active && in_array($actor->role, [UserRole::Admin, UserRole::Manager], true), 403);
        $this->stationAccess->authorize($actor, $order->station_id);
        $this->authorizeNewRefund($order, $request);
        $draft = $this->calculateDraft($actor, $order, $request['scope'], $this->selection($request['items'] ?? []));
        $selected = collect($draft['lines'])->where('restock_quantity', '!=', '0.00')->pluck('order_item_id');
        if ($selected->isNotEmpty()) {
            $items = $order->orderItems()->whereIn('id', $selected)->with('item')->get();
            foreach ($items as $item) {
                $this->assertRestockProduct($item, $item->item);
            }
        }

        $expiresAt = now()->timestamp + self::PREVIEW_LIFETIME_SECONDS;

        return $draft + ['funding_source' => RefundPayout::UNREMITTED_CASH, 'preview_token' => $this->previewToken($actor, $order, $draft, $expiresAt)];
    }

    public function post(User $actor, Order $order, array $request): array
    {
        $key = strtolower($request['idempotency_key']);
        $items = $this->selection($request['items'] ?? []);
        $fingerprintItems = [];
        $scope = $request['scope'];
        foreach ($items as $item) {
            $restockUnits = (int) bcmul($item['restock_quantity'], '100', 0);
            $fingerprintItems[$item['order_item_id']] = [
                'quantity' => $scope === 'PARTIAL' ? (int) bcmul($item['quantity'], '100', 0) : 0,
                'restock_quantity' => $restockUnits,
            ];
        }
        $reason = trim($request['reason']);
        $fingerprint = RefundRequestFingerprint::forOperation($order->id, $actor->id, $scope, $reason, $fingerprintItems);

        try {
            return DB::transaction(function () use ($actor, $order, $items, $key, $reason, $scope, $fingerprint, $request) {
                $current = $this->lockActor($actor);
                $this->stationAccess->authorize($current, $order->station_id);
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
                $this->stationAccess->authorize($current, $locked->station_id);
                abort_if($locked->customer_id !== $order->customer_id || $locked->payment_method !== $order->payment_method, 409, 'The original Order changed. Review it and try again.');
                if ($existing = $this->replay($locked, $key, $fingerprint)) {
                    return [$existing, false];
                }

                $this->authorizeNewRefund($locked, $request);
                $soldItems = OrderItem::query()->where('order_id', $locked->id)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $draft = $this->calculateDraft($current, $locked, $scope, $items);
                $this->assertCurrentPreview($current, $locked, $draft, $request['preview_token'] ?? '');
                $restockItems = [];
                foreach ($draft['lines'] as $line) {
                    if ($line['restock_quantity'] !== '0.00') {
                        $restockItems[$line['order_item_id']] = $soldItems[$line['order_item_id']];
                    }
                }
                $balances = [];
                if ($restockItems !== []) {
                    $balances = $this->lockRestockBalances($locked, $restockItems);
                }

                return [$this->record($locked, $current, $scope, $reason, $key, $fingerprint, $draft, $restockItems, $balances), true];
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            // A competing request on another Order can win the global key after our first read.
            return DB::transaction(function () use ($actor, $order, $key, $fingerprint, $error) {
                $current = $this->lockActor($actor);
                $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
                $this->stationAccess->authorize($current, $locked->station_id);
                $existing = $this->replay($locked, $key, $fingerprint);
                if (! $existing) {
                    throw $error;
                }

                return [$existing, false];
            }, 3);
        }
    }

    private function selection(array $items): array
    {
        return array_map(fn ($item) => [
            'order_item_id' => (int) $item['order_item_id'],
            'quantity' => (string) ($item['quantity'] ?? ''),
            'restock_quantity' => (string) ($item['restock_quantity'] ?? '0'),
        ], $items);
    }

    private function authorizeNewRefund(Order $order, array $request): void
    {
        abort_unless($order->payment_method === 'cash', 409, self::CASH_ONLY_MESSAGE);
        abort_if($order->remitted_at !== null, 409, self::REMITTED_MESSAGE);
        abort_unless(self::cashTestingEnabled(), 404);
        abort_if(array_key_exists('funding_source', $request), 422, 'The Refund funding source is assigned by the system.');
    }

    private function calculateDraft(User $actor, Order $order, string $scope, array $items): array
    {
        abort_unless(self::supportsCashOrder($order), 409,
            'The original Order is outside the enabled Refund scope.');
        try {
            $review = $this->eligibility->evaluate($actor, $order->id);
        } catch (DomainException|InvalidArgumentException) {
            abort(409, 'The historical Order amounts or quantities require review.');
        }
        abort_unless($review['technical_eligible'], 409, 'There is no remaining refundable quantity.');
        try {
            $draft = $this->calculator->calculate($review, $scope, $items);
        } catch (InvalidArgumentException $error) {
            abort(422, $error->getMessage());
        }
        abort_if($draft['refund_cents'] === 0, 409, 'The refund must have a positive economic amount.');
        abort_if(! self::completeEligibilityTestingEnabled() && collect($draft['lines'])->contains(fn ($line) => $line['restock_quantity'] !== '0.00'),
            422, 'Refund inventory restoration is disabled.');
        $draft['remaining_outstanding_cents'] = 0;
        $draft['gross_cents'] = array_sum(array_column($draft['lines'], 'gross_cents'));
        $draft['discount_cents'] = array_sum(array_column($draft['lines'], 'discount_cents'));

        return $draft;
    }

    private function assertCurrentPreview(User $actor, Order $order, array $draft, string $token): void
    {
        $parts = explode('.', $token, 2);
        $expiresAt = (int) $parts[0];
        abort_unless(count($parts) === 2 && $expiresAt > now()->timestamp
            && hash_equals($this->previewToken($actor, $order, $draft, $expiresAt), $token),
            409, 'A current Refund preview is required. Refresh the preview and confirm again.');
    }

    private function previewToken(User $actor, Order $order, array $draft, int $expiresAt): string
    {
        unset($draft['policy_blocks']);

        $key = config('app.key');
        abort_unless(is_string($key) && $key !== '', 503, 'Refund preview signing is unavailable.');

        $signed = json_encode([
            $expiresAt, $actor->id, $actor->role->value, $actor->station_id, $order->id, $order->station_id,
            $draft, RefundPayout::UNREMITTED_CASH,
        ], JSON_THROW_ON_ERROR);

        return $expiresAt.'.'.hash_hmac('sha256', $signed, $key);
    }

    public function confirmPayout(User $actor, Refund $refund, string $key, string $reference): Refund
    {
        abort_unless(self::cashTestingEnabled() || self::accountingFundedTestingEnabled(), 404);
        $key = strtolower($key);
        $reference = trim($reference);

        try {
            return DB::transaction(function () use ($actor, $refund, $key, $reference) {
                $current = $this->lockActor($actor);
                $order = Order::query()->lockForUpdate()->findOrFail($refund->order_id);
                $this->stationAccess->authorize($current, $order->station_id);
                abort_unless($refund->station_id === $order->station_id, 404);
                $payout = $refund->payout()->lockForUpdate()->first();
                abort_unless($payout && bccomp($refund->cash_refund_amount, '0', 2) > 0, 409, 'This Refund has no applicable cash payout.');
                abort_unless(self::fundingEnabled($payout->funding_source), 409, 'The cash payout funding capability is disabled.');

                if ($payout->paid_at) {
                    abort_unless($payout->confirmation_key === $key && $payout->paid_by_id === $current->id
                        && $payout->handover_reference === $reference, 409, 'This payout was already confirmed.');

                    return $refund;
                }

                abort_unless(self::supportsOrderShape($order, true) && match ($order->payment_method) {
                    'cash' => $payout->funding_source === self::fundingFor($order),
                    'credit' => $order->customer_id !== null && $order->remitted_at === null
                        && $payout->funding_source === RefundPayout::ACCOUNTING_REFUND_FUNDS,
                    default => false,
                },
                    409, 'The funding source does not match the original sale.');
                $payout->forceFill([
                    'paid_by_id' => $current->id, 'paid_at' => now()->utc(),
                    'confirmation_key' => $key, 'handover_reference' => $reference,
                ])->save();
                app(AuditLogService::class)->record(
                    AuditModule::Refund, AuditAction::RefundHandoverConfirmed, $order->station,
                    AuditEntity::Refund, $refund->id, $refund->refund_number,
                    oldValues: ['status' => 'PENDING_PAYOUT'],
                    newValues: ['status' => 'PAID_OUT', 'cash_amount' => $refund->cash_refund_amount],
                    metadata: $this->auditOrder($order) + ['processor_id' => $refund->processed_by_id,
                        'payout_id' => $payout->id, 'funding_source' => $payout->funding_source,
                        'confirmed_at' => $payout->paid_at->utc()->format('Y-m-d\TH:i:s\Z'),
                        'has_handover_reference' => filled($payout->handover_reference)],
                    eventKey: 'refund:'.$refund->id.':handover',
                );

                return $refund;
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            if (RefundPayout::query()->where('confirmation_key', $key)->exists()) {
                abort(409, 'This confirmation key was used for another payout.');
            }

            throw $error;
        }
    }

    private static function fundingFor(Order $order): string
    {
        return $order->remitted_at === null
            ? RefundPayout::UNREMITTED_CASH
            : RefundPayout::ACCOUNTING_REFUND_FUNDS;
    }

    public static function fundingEnabled(string $source): bool
    {
        return match ($source) {
            RefundPayout::UNREMITTED_CASH => self::cashTestingEnabled(),
            RefundPayout::ACCOUNTING_REFUND_FUNDS => self::accountingFundedTestingEnabled(),
            default => false,
        };
    }

    private function lockActor(User $actor): User
    {
        $current = User::query()->sharedLock()->findOrFail($actor->id);
        abort_unless($current->is_active && in_array($current->role, [UserRole::Admin, UserRole::Manager], true), 403);
        if ($current->role === UserRole::Manager) {
            $station = $this->stationAccess->stationId($current);
            abort_unless($station === $actor->station_id, 409, 'Your Station assignment changed. Reload and try again.');
        }
        abort_unless($current->role === $actor->role, 403);

        $session = $actor->currentAccessToken();
        if ($session instanceof PersonalAccessToken && $session->exists) {
            $token = $current->tokens()->sharedLock()->find($session->getKey());
            $expiration = config('sanctum.expiration');
            abort_unless($token && ! $token->expires_at?->isPast()
                && (! $expiration || $token->created_at->gt(now()->subMinutes($expiration))),
                401, 'This session is no longer valid. Sign in and review the Refund history.');
        }

        return $current;
    }

    private function replay(Order $order, string $key, string $fingerprint): ?Refund
    {
        $existing = Refund::query()->where('idempotency_key', $key)->first();
        if ($existing) {
            abort_unless($existing->order_id === $order->id && hash_equals($existing->request_fingerprint, $fingerprint), 409, 'This request key was used for another operation.');
            abort_unless($existing->station_id === $order->station_id, 404);
        }

        return $existing;
    }

    private function lockRestockBalances(Order $order, array $soldItems): array
    {
        $productIds = collect($soldItems)->pluck('item_id')->unique()->sort()->values();
        // Match Production's first-row lock and the Station, stock, Product lock order used by checkout.
        Station::query()->lockForUpdate()->findOrFail($order->station_id);
        $balances = StationItem::query()->where('station_id', $order->station_id)->whereIn('item_id', $productIds)
            ->orderBy('item_id')->lockForUpdate()->get()->keyBy('item_id');
        $products = Item::query()->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($soldItems as $soldItem) {
            $this->assertRestockProduct($soldItem, $products->get($soldItem->item_id));
        }

        foreach ($productIds as $id) {
            if (! $balances->has($id)) {
                $balances[$id] = StationItem::query()->create(['station_id' => $order->station_id, 'item_id' => $id, 'quantity' => '0.00']);
            }
        }

        return $balances->all();
    }

    private function assertRestockProduct(OrderItem $soldItem, ?Item $product): void
    {
        $reason = self::restockBlock($soldItem, $product);
        abort_if($reason !== null, 409, $reason);
    }

    public static function restockBlock(OrderItem $soldItem, ?Item $product): ?string
    {
        if (! $product || ! $product->is_active || $product->approval_status !== Item::APPROVAL_APPROVED) {
            return 'Only active, approved Products can return to sellable inventory.';
        }

        return Item::uppercase($product->units_backup) !== Item::uppercase($soldItem->unit)
            ? 'The historical Unit does not match the current Product Unit.'
            : null;
    }

    private function record(Order $order, User $actor, string $scope, string $reason, string $key, string $fingerprint, array $draft, array $restockItems, array $balances): Refund
    {
        $time = now();
        $amount = $this->money($draft['refund_cents']);
        $previous = $order->refunds()->pluck('refund_amount')
            ->reduce(fn (string $total, $value) => bcadd($total, (string) $value, 2), '0.00');
        $refund = new Refund;
        $refund->forceFill([
            'order_id' => $order->id, 'station_id' => $order->station_id, 'processed_by_id' => $actor->id,
            'processor_role' => $actor->role->value, 'scope' => $scope, 'reason' => $reason,
            'idempotency_key' => $key, 'request_fingerprint' => $fingerprint,
            'refund_number' => $this->numbers->next($time), 'refunded_at' => $time->utc(),
            'refund_amount' => $amount, 'receivable_adjustment_amount' => '0.00',
            'cash_refund_amount' => $this->money($draft['cash_component_cents']),
        ])->save();

        foreach ($draft['lines'] as $line) {
            $refundItem = new RefundItem;
            $refundItem->forceFill([
                'refund_id' => $refund->id, 'order_item_id' => $line['order_item_id'],
                'item_code_snapshot' => $line['item_code_snapshot'], 'item_name_snapshot' => $line['item_name_snapshot'],
                'unit_snapshot' => $line['unit_snapshot'], 'refunded_quantity' => $line['refunded_quantity'],
                'historical_unit_price' => $this->money($line['historical_unit_price_cents']),
                'gross_refund_amount' => $this->money($line['gross_cents']),
                'allocated_discount_amount' => $this->money($line['discount_cents']),
                'refund_amount' => $this->money($line['net_cents']), 'restock_quantity' => $line['restock_quantity'],
            ])->save();
            if (isset($restockItems[$refundItem->order_item_id])) {
                $soldItem = $restockItems[$refundItem->order_item_id];
                $balance = $balances[$soldItem->item_id];
                $quantity = bcadd($balance->quantity, $line['restock_quantity'], 2);
                abort_if(bccomp($quantity, '9999999999.99', 2) > 0, 409, 'Refund restoration exceeds the supported stock balance.');
                $balance->update(['quantity' => $quantity]);
                InventoryMovement::query()->create([
                    'station_item_id' => $balance->id, 'item_id' => $soldItem->item_id, 'order_item_id' => $soldItem->id,
                    'quantity_change' => $line['restock_quantity'], 'type' => 'REFUND_RESTOCK',
                    'reference_type' => 'refund_item', 'reference_id' => $refundItem->id, 'actor_id' => $actor->id,
                    'notes' => $reason,
                ]);
            }
        }

        $refund->payout()->save((new RefundPayout)->forceFill(['funding_source' => RefundPayout::UNREMITTED_CASH]));
        $remaining = $this->money($draft['remaining_economic_cents']);
        $restored = array_reduce($draft['lines'],
            fn (string $total, array $line) => bcadd($total, $line['restock_quantity'], 2), '0.00');
        app(AuditLogService::class)->record(
            AuditModule::Refund, AuditAction::RefundRecorded, $order->station,
            AuditEntity::Refund, $refund->id, $refund->refund_number,
            oldValues: ['cumulative_refund' => $previous, 'remaining_amount' => bcadd($remaining, $amount, 2)],
            newValues: ['cumulative_refund' => bcadd($previous, $amount, 2), 'remaining_amount' => $remaining,
                'amount' => $amount, 'cash_amount' => $refund->cash_refund_amount, 'restored_quantity' => $restored,
                'status' => 'PENDING_PAYOUT', 'refund_scope' => $scope, 'line_count' => count($draft['lines'])],
            metadata: $this->auditOrder($order) + ['reason_recorded' => filled($reason)],
            eventKey: 'refund:'.$refund->id.':recorded',
        );

        return $refund;
    }

    private function auditOrder(Order $order): array
    {
        return array_filter(['order_id' => $order->id, 'original_or' => app(AuditLogService::class)->historicalReference($order->or_number),
            'cashier_id' => $order->cashier_id], fn ($value) => $value !== null);
    }

    private function money(int $cents): string
    {
        return bcdiv((string) $cents, '100', 2);
    }
}
