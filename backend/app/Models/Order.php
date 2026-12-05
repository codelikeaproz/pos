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
        return $query->cashRemittanceHistory()->whereNull('remitted_at');
    }

    public static function effectiveAmountSql(): string
    {
        return "CASE WHEN orders.status = 'VOIDED' THEN 0 ELSE orders.total_amount - (SELECT COALESCE(SUM(amount), 0) FROM order_item_voids WHERE order_item_voids.order_id = orders.id) END";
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
