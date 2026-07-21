<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Schedulable tour slots (tours.md). A manager defines bookable windows
 * (date, time window, capacity).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tour_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('window'); // "10:00-11:00"
            $table->unsignedInteger('capacity')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['estate_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_slots');
    }
};
