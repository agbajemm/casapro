<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Marketplace reports (community.md). Feeds the moderation queue; a report fires
 * marketplace.listing_reported for AI triage when enabled.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained('marketplace_listings')->cascadeOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->string('status')->default('open'); // open | resolved
            $table->dateTime('created_at')->useCurrent();

            $table->index(['estate_id', 'listing_id']);
            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_reports');
    }
};
