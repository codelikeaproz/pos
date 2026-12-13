<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refund_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refund_id')->unique()->constrained()->restrictOnDelete();
            $table->string('funding_source', 32);
            $table->foreignId('paid_by_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->string('handover_reference', 120)->nullable();
            $table->uuid('confirmation_key')->nullable()->unique();
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::connection()->getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::statement("CREATE TRIGGER refund_payouts_check_{$event} BEFORE {$event} ON refund_payouts
                    WHEN (NEW.paid_at IS NULL) != (NEW.paid_by_id IS NULL)
                      OR (NEW.paid_at IS NULL) != (NEW.confirmation_key IS NULL)
                      OR (NEW.paid_at IS NULL) != (NEW.handover_reference IS NULL)
                    BEGIN SELECT RAISE(ABORT, 'Invalid refund payout confirmation'); END");
            }
        } else {
            DB::statement('ALTER TABLE refund_payouts ADD CONSTRAINT refund_payouts_confirmation_complete CHECK (
                (paid_at IS NULL) = (paid_by_id IS NULL)
                AND (paid_at IS NULL) = (confirmation_key IS NULL)
                AND (paid_at IS NULL) = (handover_reference IS NULL)
            )');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_payouts');
    }
};
