<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Amenity reservation (amenities.md). status walks pending_payment -> confirmed
 * -> checked_in, or -> cancelled. qr_token is single-window, minted on confirm.
 * starts_at/ends_at are nullable at the schema level (MariaDB NOT NULL datetime
 * caveat) but always set by the reservation service.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained('amenities')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('party_size')->default(1);
            $table->string('status')->default('pending_payment'); // pending_payment | confirmed | cancelled | checked_in
            $table->string('qr_token')->nullable();
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'amenity_id', 'starts_at']);
            $table->index(['estate_id', 'user_id']);
            $table->index(['estate_id', 'status']);
            $table->index(['qr_token']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
