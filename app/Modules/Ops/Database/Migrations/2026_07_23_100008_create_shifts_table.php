<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Roster slot for a staff member (ops.md). starts_at/ends_at are nullable at
 * the schema level (MariaDB NOT NULL datetime caveat) but required by the request.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff_profiles')->cascadeOnDelete();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('location')->nullable();
            $table->string('qr_token')->nullable();
            $table->string('status')->default('scheduled'); // scheduled | active | completed | missed
            $table->timestamps();

            $table->index(['estate_id', 'staff_id']);
            $table->index(['estate_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
