<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** [T] Preventive maintenance schedule per asset (ops.md): cadence + next_due_at. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained()->cascadeOnDelete();
            $table->string('cadence'); // weekly | monthly | quarterly | biannual | annual
            $table->dateTime('next_due_at')->nullable();
            $table->dateTime('last_done_at')->nullable();
            $table->string('status')->default('active'); // active | paused
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'next_due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_schedules');
    }
};
