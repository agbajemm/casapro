<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-user base notification preferences (core.md 3.9). The /me endpoint is
 * NO-TENANT so the row is keyed by user; estate_id is reserved (nullable) for a
 * future per-estate override layer. Quiet-by-default is product policy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('estate_id')->nullable();
            $table->json('channels')->nullable();
            $table->json('categories')->nullable();
            $table->json('quiet_hours')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'estate_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
    }
};
