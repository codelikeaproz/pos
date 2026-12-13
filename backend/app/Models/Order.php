<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public function scopeCashRemittanceHistory(Builder $query): Builder
    {
        return $query->where('payment_method', 'cash')->where('status', '!=', 'VOIDED');
    }

    public function scopePendingCashRemittance(Builder $query): Builder
    {
        return $query->cashRemittanceHistory()->whereNull('remitted_at')
            ->whereRaw(self::pendingPayoutSql().' = 0')
            ->whereRaw('('.self::confirmedCashPayoutSql().' = 0 OR ROUND('.self::remittableCashSql().' * 100) > 0)');
    }

    public function scopeWithCashRemittanceState(Builder $query): Builder
    {
        return $query->addSelect([
            'cash_payout_pending' => fn ($subquery) => $subquery->selectRaw(self::pendingPayoutSql()),
            'confirmed_cash_payout' => fn ($subquery) => $subquery->selectRaw(self::confirmedCashPayoutSql()),
            'remittable_cash_amount' => fn ($subquery) => $subquery->selectRaw('ROUND('.self::remittableCashSql().', 2)'),
        ]);
    }

    public static function pendingPayoutSql(): string
    {
        return self::pendingUnremittedCashSql('COUNT(*)');
    }

    public static function pendingUnremittedCashAmountSql(): string
    {
        return self::pendingUnremittedCashSql('COALESCE(SUM(ROUND(refunds.cash_refund_amount * 100)), 0)');
    }

    private static function pendingUnremittedCashSql(string $aggregate): string
    {
        return "(SELECT {$aggregate} FROM refunds LEFT JOIN refund_payouts ON refund_payouts.refund_id = refunds.id
            WHERE refunds.order_id = orders.id AND refunds.cash_refund_amount > 0
            AND (refund_payouts.id IS NULL OR (refund_payouts.paid_at IS NULL AND refund_payouts.funding_source = 'UNREMITTED_CASH')))";
    }

    public static function confirmedCashPayoutSql(): string
    {
        return "(SELECT COALESCE(SUM(refunds.cash_refund_amount), 0) FROM refunds
            JOIN refund_payouts ON refund_payouts.refund_id = refunds.id WHERE refunds.order_id = orders.id
            AND refund_payouts.paid_at IS NOT NULL AND refund_payouts.funding_source = 'UNREMITTED_CASH')";
    }

    public static function remittableCashSql(): string
    {
        return '('.self::effectiveAmountSql().' - '.self::confirmedCashPayoutSql().')';
    }

    public static function effectiveAmountSql(): string
    {
        return "CASE WHEN orders.status = 'VOIDED' THEN 0 ELSE orders.total_amount - (SELECT COALESCE(SUM(amount), 0) FROM order_item_voids WHERE order_item_voids.order_id = orders.id) END";
    }

    public static function receivableAdjustmentSql(): string
    {
        return '(SELECT COALESCE(SUM(receivable_adjustment_amount), 0) FROM refunds WHERE refunds.order_id = orders.id)';
    }

    public static function creditChargeSql(): string
    {
        return '('.self::effectiveAmountSql().' - '.self::receivableAdjustmentSql().')';
    }

    public function creditCharge(): string
    {
        return bcsub($this->netAmount(), $this->receivableAdjustmentAmount(), 2);
    }

    public function receivableAdjustmentAmount(): string
    {
        $amount = array_key_exists('receivable_adjustment', $this->getAttributes())
            ? $this->receivable_adjustment
            : $this->refunds()->sum('receivable_adjustment_amount');

        return bcadd((string) ($amount ?? '0'), '0', 2);
    }

    public function scopeWithCreditPayoutSummary(Builder $query): Builder
    {
        return $query->withSum('refunds as credit_cash_obligations', 'cash_refund_amount')
            ->withSum([
                'refunds as credit_cash_returned' => fn ($refunds) => $refunds->whereHas('payout',
                    fn ($payout) => $payout->where('funding_source', RefundPayout::ACCOUNTING_REFUND_FUNDS)->whereNotNull('paid_at')),
            ], 'cash_refund_amount');
    }

    public function creditPayoutSummary(): array
    {
        $summary = array_key_exists('credit_cash_obligations', $this->getAttributes())
            ? $this
            : self::query()->select('id')->withCreditPayoutSummary()->findOrFail($this->id);

        return [
            bcadd((string) ($summary->credit_cash_obligations ?? '0'), '0', 2),
            bcadd((string) ($summary->credit_cash_returned ?? '0'), '0', 2),
        ];
    }

    /** @var list<string> */
    protected $fillable = ['order_number', 'or_number', 'ordered_at', 'station_id', 'cashier_id', 'customer_id', 'payment_method', 'transaction_type', 'misc_reference_number', 'misc_payer_name', 'misc_description', 'status', 'customer_count', 'senior_count', 'senior_name', 'senior_id_number', 'subtotal_amount', 'discount_amount', 'tax_status_snapshot', 'vat_rate_snapshot', 'vat_exempt_sales', 'total_amount', 'cash_received', 'change_amount', 'remitted_at', 'remitted_by_id', 'voided_by_id', 'voided_at', 'void_reason'];

    protected static function booted(): void
    {
        static::saving(function (Order $order) {
            if ($order->payment_method === 'credit' && ! $order->customer_id) {
                throw new \DomainException('A credit order requires a Customer.');
            }
            if ($order->subtotal_amount === null) {
                $order->subtotal_amount = $order->total_amount;
            }
            if ($order->discount_amount === null) {
                $order->discount_amount = '0.00';
            }
        });
    }

    protected function casts(): array
    {
        return ['ordered_at' => 'datetime', 'remitted_at' => 'datetime', 'voided_at' => 'datetime', 'subtotal_amount' => 'decimal:2', 'discount_amount' => 'decimal:2', 'vat_rate_snapshot' => 'decimal:2', 'vat_exempt_sales' => 'decimal:2', 'total_amount' => 'decimal:2', 'cash_received' => 'decimal:2', 'change_amount' => 'decimal:2'];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function remittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'remitted_by_id');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function creditPayments(): HasMany
    {
        return $this->hasMany(CreditPayment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function itemVoids(): HasMany
    {
        return $this->hasMany(OrderItemVoid::class);
    }

    public function voidAmount(): string
    {
        if ($this->status === 'VOIDED') {
            return $this->total_amount;
        }
        if ($this->status !== 'PARTIALLY_VOIDED') {
            return '0.00';
        }
        $amount = $this->item_voids_sum_amount ?? ($this->relationLoaded('itemVoids') ? $this->itemVoids->sum('amount') : $this->itemVoids()->sum('amount'));

        return number_format((float) $amount, 2, '.', '');
    }

    public function netAmount(): string
    {
        return number_format(max((float) $this->total_amount - (float) $this->voidAmount(), 0), 2, '.', '');
    }
}
