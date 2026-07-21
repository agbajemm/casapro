<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Units a manager has marked available for tours, with the public asking
 * figure (tours.md). asking_rent is integer kobo. The public payload exposes a
 * deliberate subset (no occupancy/owner/internal data).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_unit_availability', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->boolean('available')->default(true);
            $table->unsignedBigInteger('asking_rent_kobo')->nullable();
            $table->string('asking_period')->nullable(); // annual | monthly
            $table->timestamps();

            $table->unique(['estate_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_unit_availability');
    }
};
