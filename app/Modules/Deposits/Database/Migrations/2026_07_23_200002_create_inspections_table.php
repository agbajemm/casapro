<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Move-in / move-out inspection (deposits.md M11). Completing locks the set
 * and the photo timestamps become evidence-grade.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('occupancy_id')->nullable()->constrained('unit_occupancies')->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('kind'); // move_in | move_out
            $table->string('status')->default('open'); // open | completed
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'kind']);
            $table->index('booking_id');
            $table->index('occupancy_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspections');
    }
};
