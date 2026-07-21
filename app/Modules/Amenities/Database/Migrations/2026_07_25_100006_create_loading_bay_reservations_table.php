<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Loading bay slot reservation (amenities.md). Reuses the same conflict-
 * prevention semantics as amenities: overlaps on the same bay are rejected under a
 * row-level lock. starts_at/ends_at nullable at the schema level (MariaDB caveat).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loading_bay_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('bay_label')->default('bay-1');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status')->default('reserved'); // reserved | cancelled
            $table->dateTime('cancelled_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'bay_label', 'starts_at']);
            $table->index(['estate_id', 'unit_id']);
            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loading_bay_reservations');
    }
};
