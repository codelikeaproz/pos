<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->index(['station_id', 'item_id', 'is_active'], 'prices_station_item_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prices');
    }
};
