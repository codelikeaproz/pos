<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('or_number')->nullable()->unique();
            $table->dateTime('ordered_at');
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('payment_method', 32);
            $table->string('transaction_type', 16)->default('SALE')->index();
            $table->string('misc_reference_number', 100)->nullable();
            $table->string('misc_payer_name')->nullable();
            $table->string('misc_description', 500)->nullable();
            $table->string('status', 32)->default('COMPLETED')->index();
            $table->unsignedInteger('customer_count')->nullable();
            $table->unsignedInteger('senior_count')->nullable();
            $table->string('senior_name')->nullable();
            $table->string('senior_id_number', 100)->nullable();
            $table->decimal('subtotal_amount', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->string('tax_status_snapshot', 32)->nullable();
            $table->decimal('vat_rate_snapshot', 5, 2)->nullable();
            $table->decimal('vat_exempt_sales', 12, 2)->nullable();
            $table->decimal('total_amount', 12, 2);
            $table->decimal('cash_received', 12, 2)->nullable();
            $table->decimal('change_amount', 12, 2)->nullable();
            $table->dateTime('remitted_at')->nullable()->index();
            $table->foreignId('remitted_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('voided_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('voided_at')->nullable();
            $table->string('void_reason', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
