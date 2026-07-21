<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Room-by-room inspection photos (deposits.md). captured_at is recorded
 * server-side from the client-supplied field (not trusted EXIF) and becomes
 * evidence-grade on inspection.complete (SECURITY.md 10.4). Private disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspection_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inspection_id')->constrained('inspections')->cascadeOnDelete();
            $table->string('room');
            $table->string('path');
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'inspection_id']);
            $table->index(['inspection_id', 'room']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspection_photos');
    }
};
