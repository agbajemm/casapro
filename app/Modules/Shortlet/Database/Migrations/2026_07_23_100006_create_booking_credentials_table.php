<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] The composed provisioning references for a booking (shortlet.md check-in).
 * B5 never stores the plaintext gate code or WiFi password: only the owning
 * module reference and non-secret metadata (window, expiry, ssid, verify_url).
 * The reveal boundary (SEC-P2-11) is enforced by never persisting the code here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('kind'); // gate_code | badge | wifi
            $table->string('status')->default('active'); // active | revoked | expired
            $table->string('reference'); // owning-module issuance reference
            $table->json('meta')->nullable(); // window/expiry/ssid/verify_url (no secrets)
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->unique(['estate_id', 'booking_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_credentials');
    }
};
