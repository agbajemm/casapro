<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Meter readings (utilities.md). value and consumption are decimals of the
 * meter unit (kWh, m3). consumption is derived server-side from the previous
 * reading. source records provenance; resident-submitted readings are flagged
 * for review before they drive billing or vending (SEC-P2-15).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meter_id')->constrained('meters')->cascadeOnDelete();
            $table->decimal('value', 14, 3);
            $table->decimal('consumption', 14, 3)->default(0);
            $table->string('source')->default('manual'); // manual | import | snap | resident
            $table->boolean('flagged_for_review')->default(false);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('read_at')->useCurrent();
            $table->timestamps();

            $table->index(['estate_id', 'meter_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
