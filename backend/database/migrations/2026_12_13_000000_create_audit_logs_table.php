<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('user_name')->nullable();
            $table->string('user_role', 24)->nullable();
            $table->foreignId('actor_station_id')->nullable()->constrained('stations')->restrictOnDelete();
            $table->string('actor_station_name')->nullable();
            $table->foreignId('station_id')->nullable()->constrained('stations')->restrictOnDelete();
            $table->string('station_name')->nullable();
            $table->string('module', 32);
            $table->string('action', 40);
            $table->string('entity_type', 32)->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->json('metadata')->nullable();
            $table->string('event_key', 120)->nullable()->unique();
            $table->timestamp('created_at');

            $table->index(['created_at', 'id']);
            $table->index(['station_id', 'created_at', 'id']);
            $table->index(['user_id', 'created_at', 'id']);
            $table->index(['actor_station_id', 'created_at', 'id']);
            $table->index(['module', 'action', 'created_at', 'id']);
            $table->index('reference_number');
            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
