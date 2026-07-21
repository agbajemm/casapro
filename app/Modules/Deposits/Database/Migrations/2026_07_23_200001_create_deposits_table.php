<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Refundable caution-fee ledger per occupancy or booking (deposits.md M11).
 * Double-entry invariant: collected = held = deducted + refunded + balance, no
 * negative holds. All amounts integer kobo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('occupancy_id')->nullable()->constrained('unit_occupancies')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            // pending | collecting | held | refunded | closed
            $table->string('status')->default('pending');
            $table->string('currency', 8)->default('NGN');
            $table->unsignedBigInteger('required_kobo')->default(0);
            $table->unsignedBigInteger('collected_kobo')->default(0);
            $table->unsignedBigInteger('held_kobo')->default(0);
            $table->unsignedBigInteger('deducted_kobo')->default(0);
            $table->unsignedBigInteger('refunded_kobo')->default(0);
            $table->string('payment_reference')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('held_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index('occupancy_id');
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deposits');
    }
};
