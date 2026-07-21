<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] The immutable delivery status trail (deliveries.md 2.1, C5). One append-only
 * row per lifecycle transition (expected/arrived/in_custody/out_for_handover/
 * collected, plus hold/release authorizations). This trail answers "I never got
 * it" disputes independently of the audit chain, so it is never updated in place:
 * created_at only, no updated_at (MariaDB useCurrent).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
            $table->string('type'); // expected|arrived|in_custody|out_for_handover|collected|held|released
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['estate_id', 'delivery_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_events');
    }
};
