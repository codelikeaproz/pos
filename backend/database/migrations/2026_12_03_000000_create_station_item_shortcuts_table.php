<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('station_item_shortcuts', function (Blueprint $table) {
            $table->foreignId('station_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('shortcut');
            $table->primary(['station_id', 'item_id']);
            $table->unique(['station_id', 'shortcut']);
        });

        DB::table('station_item_shortcuts')->insertUsing(['station_id', 'item_id', 'shortcut'],
            DB::table('station_items')->join('items', 'items.id', '=', 'station_items.item_id')
                ->whereNotNull('items.pos_shortcut')->select('station_items.station_id', 'items.id', 'items.pos_shortcut'));
    }

    public function down(): void
    {
        Schema::dropIfExists('station_item_shortcuts');
    }
};
