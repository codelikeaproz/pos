<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_sequences', function (Blueprint $table) {
            $table->date('sequence_date')->primary();
            $table->unsignedInteger('last_number');
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->string('refund_number', 19)->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            $table->foreignId('processed_by_id')->constrained('users')->restrictOnDelete();
            $table->string('processor_role', 32);
            $table->string('scope', 8);
            $table->decimal('refund_amount', 12, 2);
            $table->decimal('receivable_adjustment_amount', 12, 2);
            $table->decimal('cash_refund_amount', 12, 2);
            $table->string('reason', 500);
            $table->dateTime('refunded_at');
            $table->uuid('idempotency_key')->unique();
            $table->char('request_fingerprint', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'refunded_at']);
            $table->index(['station_id', 'refunded_at']);
            $table->index('refunded_at');
            $table->index('processed_by_id');
        });

        Schema::create('refund_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refund_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->string('item_code_snapshot', 255);
            $table->string('item_name_snapshot', 255);
            $table->string('unit_snapshot', 50);
            $table->decimal('refunded_quantity', 12, 2);
            $table->decimal('historical_unit_price', 12, 2);
            $table->decimal('gross_refund_amount', 12, 2);
            $table->decimal('allocated_discount_amount', 12, 2);
            $table->decimal('refund_amount', 12, 2);
            $table->decimal('restock_quantity', 12, 2)->default(0);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['refund_id', 'order_item_id']);
            $table->index('order_item_id');
        });

        $this->check('refunds', ['refund_amount', 'receivable_adjustment_amount', 'cash_refund_amount'],
            'ROUND(refund_amount * 100) = ROUND(receivable_adjustment_amount * 100) + ROUND(cash_refund_amount * 100)');
        $this->check('refund_items', ['refunded_quantity', 'restock_quantity', 'historical_unit_price', 'gross_refund_amount', 'allocated_discount_amount', 'refund_amount'],
            'refunded_quantity > 0 AND restock_quantity <= refunded_quantity AND ROUND(refund_amount * 100) = ROUND(gross_refund_amount * 100) - ROUND(allocated_discount_amount * 100)');
    }

    private function check(string $table, array $decimalColumns, string $condition): void
    {
        foreach ($decimalColumns as $column) {
            $condition .= " AND {$column} >= 0";
        }
        if (DB::getDriverName() === 'sqlite') {
            // SQLite cannot add a named CHECK and does not enforce DECIMAL(12,2).
            foreach ($decimalColumns as $column) {
                $condition .= " AND typeof({$column}) IN ('integer', 'real') AND {$column} <= 9999999999.99 AND {$column} = ROUND({$column}, 2)";
            }
            $columns = implode('|', $decimalColumns);
            $condition = preg_replace('/\b('.$columns.')\b/', 'NEW.$1', $condition);
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement("CREATE TRIGGER {$table}_valid_{$event} BEFORE {$event} ON {$table} WHEN NOT ({$condition}) BEGIN SELECT RAISE(ABORT, 'Invalid refund values'); END");
            }

            return;
        }

        DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_valid_values CHECK ({$condition})");
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_items');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('refund_sequences');
    }
};
