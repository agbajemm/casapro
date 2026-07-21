<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [G] Global webhook dedupe store (B2.md: webhook_events is [G], off the
 * BelongsToEstate trait). Uniqueness on (provider, event_signature) is the
 * dedupe guard (SECURITY.md 9); a replayed event short-circuits to 200 with no
 * reprocessing. Not tenant scoped: the webhook arrives before an estate is
 * resolved.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider'); // paystack
            $table->string('event_signature'); // event id + data.reference
            $table->string('event_type')->nullable();
            $table->string('reference')->nullable();
            $table->json('payload')->nullable();
            $table->string('status')->default('received'); // received | processed | stale | duplicate | invalid
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['provider', 'event_signature']);
            $table->index(['reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
