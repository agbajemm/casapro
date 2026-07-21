<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] High-rise service-lift booking for move-in/out (amenities.md). Overlaps on the
 * shared lift are rejected under a row-level lock. starts_at/ends_at nullable at the
 * schema level (MariaDB caveat) but required by the request.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lift_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('lift_ref')->default('service-lift'); // which shared lift
            $table->string('move_type')->default('move_in'); // move_in | move_out
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status')->default('confirmed'); // confirmed | cancelled
            $table->dateTime('cancelled_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'lift_ref', 'starts_at']);
            $table->index(['estate_id', 'unit_id']);
            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lift_bookings');
    }
};
