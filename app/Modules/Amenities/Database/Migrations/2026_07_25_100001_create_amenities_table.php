<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Bookable amenity registry (amenities.md). kind covers pool, gym, tennis,
 * hall, ev, spa, other. Booking rules live in amenity_rules (one row per amenity).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amenities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('kind')->default('other'); // pool | gym | tennis | hall | ev | spa | other
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('status')->default('active'); // active | inactive
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amenities');
    }
};
