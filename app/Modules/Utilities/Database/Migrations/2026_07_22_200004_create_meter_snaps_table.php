<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Meter Snap submissions (utilities.md). B2 owns the row creation and the
 * review-queue write; B6 owns the vision model call through the MeterVisionService
 * seam. When AI is off the endpoint degrades to a designed disabled state and no
 * snap row is created.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_snaps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meter_id')->constrained('meters')->cascadeOnDelete();
            $table->foreignId('reading_id')->nullable()->constrained('meter_readings')->nullOnDelete();
            $table->string('image_path')->nullable();
            $table->string('status')->default('queued'); // queued | auto_applied | review | reviewed | rejected
            $table->decimal('extracted_value', 14, 3)->nullable();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_snaps');
    }
};
