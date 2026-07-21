<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] The dunning ladder definition (B2 owns the tables; B6's Collections Agent
 * writes the drafts). A sequence describes the escalation: which tone level
 * fires how many days after due, and whether it auto-sends (levels 1 to 2) or
 * requires manager approval with step-up (levels 3 to 5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dunning_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('tone_level'); // 1..5
            $table->unsignedSmallInteger('days_after_due');
            $table->boolean('auto_send')->default(false); // true only for levels 1..2
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['estate_id', 'active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dunning_sequences');
    }
};
