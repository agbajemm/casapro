<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Nightly rate + availability per listing per date (shortlet.md M10).
 * nightly_rate is integer kobo. One row per listing per calendar day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_calendars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained('shortlet_listings')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('nightly_rate_kobo')->default(0);
            $table->boolean('available')->default(true);
            $table->unsignedInteger('min_nights')->nullable();
            $table->timestamps();

            $table->unique(['estate_id', 'listing_id', 'date']);
            $table->index(['listing_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_calendars');
    }
};
