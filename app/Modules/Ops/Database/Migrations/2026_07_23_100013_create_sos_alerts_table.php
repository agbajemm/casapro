<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] SOS alert tree. SHARED with B3 (access.md): B3 owns the raise action at the
 * Gate Station and panic button; Ops (M6) owns list, detail, acknowledge, resolve.
 * Ops creates this migration so the shared table exists (see REQUESTS: sos_alerts
 * seam). Raiser PII is never exposed to unauthorized consoles (checklist item 6).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Race-safe: B3 (Access) and B4 (Ops) build in parallel. Whichever module's
        // migration runs first creates the shared table; the other no-ops.
        if (Schema::hasTable('sos_alerts')) {
            return;
        }

        Schema::create('sos_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('raised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source')->default('panic'); // panic | gate_station | ticket
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('category')->nullable();
            // Raise-time fields written by the Access module (B3); lifecycle
            // fields below are owned by Ops (B4). Union schema per the
            // orchestrator sos_alerts arbitration in DECISIONS.md.
            $table->string('kind')->default('panic'); // panic | medical | fire | security
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('note')->nullable();
            $table->timestamp('raised_at')->useCurrent();
            $table->string('status')->default('raised'); // raised | acknowledged | resolved
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('acknowledged_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('resolved_at')->nullable();
            $table->text('outcome_note')->nullable();
            $table->string('location')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'source']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sos_alerts');
    }
};
