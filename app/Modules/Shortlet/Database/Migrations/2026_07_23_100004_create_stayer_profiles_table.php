<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Stayer identity capture (shortlet.md M10). id_number is an encrypted cast
 * (SECURITY.md 5). Media lands on a private disk; a purge is scheduled 90 days
 * after verification resolves (SECURITY.md 14.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stayer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('id_type')->nullable();
            $table->text('id_number')->nullable(); // encrypted cast
            $table->string('id_media_path')->nullable();
            $table->string('selfie_media_path')->nullable();
            // not_started | pending | verified | rejected
            $table->string('verification_state')->default('not_started');
            $table->string('driver')->nullable();
            $table->string('driver_reference')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('media_purge_after')->nullable();
            $table->timestamps();

            $table->unique(['estate_id', 'booking_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stayer_profiles');
    }
};
