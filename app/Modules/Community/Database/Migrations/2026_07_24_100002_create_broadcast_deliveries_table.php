<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Broadcast fan-out rows (community.md). One row per recipient per channel. The
 * (broadcast_id, user_id, channel) unique index makes the fan-out idempotent so a
 * replayed send cannot double-deliver (SEC-P2-08).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('broadcast_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('broadcast_id')->constrained('broadcasts')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel'); // in_app | email
            $table->string('status')->default('queued'); // queued | sent
            $table->dateTime('created_at')->useCurrent();

            $table->index(['estate_id', 'broadcast_id']);
            $table->unique(['broadcast_id', 'user_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('broadcast_deliveries');
    }
};
