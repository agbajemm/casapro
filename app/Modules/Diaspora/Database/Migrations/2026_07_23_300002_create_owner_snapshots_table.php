<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Camera snapshot slots for an owned unit (diaspora.md). Upload-based first
 * (RTSP later); written by staff/manager tooling, served via short-TTL signed
 * URLs on a private disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('owner_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->string('slot'); // lobby_entrance | living_room | ...
            $table->string('path');
            $table->string('source')->default('upload'); // upload | rtsp
            $table->timestamp('captured_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_snapshots');
    }
};
