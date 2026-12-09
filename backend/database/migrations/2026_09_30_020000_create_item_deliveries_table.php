<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_number', 32)->unique();
            $table->string('status', 32)->default('DRAFT');
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            $table->foreignId('delivered_by_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('sender_note')->nullable();
            $table->text('receiver_note')->nullable();
            $table->date('production_date')->nullable();
            $table->timestamp('delivered_at');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->foreignId('taken_over_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('taken_over_at')->nullable();
            $table->foreignId('submitted_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('draft_revision')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_deliveries');
    }
};
