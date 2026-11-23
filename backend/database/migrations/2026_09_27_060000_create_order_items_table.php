<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->string('item_code');
            $table->string('item_name');
            $table->string('unit', 50);
            $table->decimal('quantity', 12, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        Schema::create('order_item_voids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->string('reason', 500);
            $table->foreignId('voided_by_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('voided_at');
            $table->timestamps();
            $table->index(['order_item_id', 'voided_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_voids');
        Schema::dropIfExists('order_items');
    }
};
