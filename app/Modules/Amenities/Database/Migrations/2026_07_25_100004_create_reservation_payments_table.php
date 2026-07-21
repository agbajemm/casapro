<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] M8-owned link between a reservation and the M4 money rail (amenities.md). Each
 * row is a fee, a deposit, or a queued refund intent; payment_id links the B2
 * Payment when the charge rides the shared checkout rail. amount is integer kobo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->unsignedBigInteger('payment_id')->nullable(); // links a B2 Payment
            $table->unsignedBigInteger('amount'); // kobo
            $table->string('purpose')->default('fee'); // fee | deposit
            $table->string('status')->default('pending'); // pending | paid | refunded | queued
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'reservation_id']);
            $table->index(['payment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_payments');
    }
};
