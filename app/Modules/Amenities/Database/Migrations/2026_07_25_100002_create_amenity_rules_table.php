<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Booking rules for an amenity (amenities.md): capacity per slot, slot length,
 * quiet hours (HH:MM stored as strings), fee and refundable deposit in kobo, and
 * the cancellation notice window that drives the refund tier. One row per amenity.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amenity_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained('amenities')->cascadeOnDelete();
            $table->unsignedInteger('capacity')->default(1);
            $table->unsignedInteger('slot_length_minutes')->default(60);
            $table->string('quiet_from')->nullable(); // HH:MM
            $table->string('quiet_to')->nullable();   // HH:MM
            $table->string('open_from')->nullable();   // HH:MM operating window start
            $table->string('open_to')->nullable();     // HH:MM operating window end
            $table->unsignedBigInteger('fee_kobo')->default(0);
            $table->unsignedBigInteger('deposit_kobo')->default(0);
            $table->unsignedInteger('cancel_notice_minutes')->default(1440); // full refund if cancelled before this window
            $table->unsignedTinyInteger('partial_refund_percent')->default(50); // within the notice window
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['estate_id', 'amenity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amenity_rules');
    }
};
