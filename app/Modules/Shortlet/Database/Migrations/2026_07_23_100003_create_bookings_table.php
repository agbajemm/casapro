<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Shortlet bookings (shortlet.md M10). Created by owner/manager (no public
 * self-serve booking this phase). Links to a bounded shortlet_guest occupancy.
 * All money integer kobo; levy computed server-side and billed to the host unit
 * through B2 Billing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained('shortlet_listings')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('occupancy_id')->nullable()->constrained('unit_occupancies')->nullOnDelete();
            $table->foreignId('stayer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('stayer_name');
            $table->string('stayer_email');
            $table->string('stayer_phone')->nullable();
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedInteger('nights');
            $table->unsignedInteger('guests')->default(1);
            $table->unsignedBigInteger('nightly_rate_kobo');
            $table->unsignedBigInteger('subtotal_kobo');
            $table->unsignedBigInteger('levy_per_night_kobo')->default(0);
            $table->unsignedBigInteger('levy_total_kobo')->default(0);
            // confirmed | checked_in | checked_out | cancelled
            $table->string('status')->default('confirmed');
            // not_started | pending | verified | rejected
            $table->string('verification_state')->default('not_started');
            $table->string('direct_link_token')->nullable();
            // Encrypted stayer-only credentials (gate code + wifi reveal token),
            // returned only in the check-in response and the stayer's own session
            // (reveal boundary, SEC-P2-11). Never surfaced on owner/manager reads.
            $table->text('stayer_secrets')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['listing_id', 'status']);
            $table->index('stayer_email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
