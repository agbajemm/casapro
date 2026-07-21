<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Per-unit shortlet opt-in with an estate approval state (shortlet.md M10).
 * base_rate is integer kobo. One listing per unit per estate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shortlet_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('base_rate_kobo')->default(0);
            $table->unsignedInteger('min_nights')->default(1);
            $table->text('house_rules')->nullable();
            $table->unsignedInteger('house_rules_version')->default(1);
            // draft | pending_approval | approved | rejected
            $table->string('status')->default('draft');
            $table->string('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['estate_id', 'unit_id']);
            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shortlet_listings');
    }
};
