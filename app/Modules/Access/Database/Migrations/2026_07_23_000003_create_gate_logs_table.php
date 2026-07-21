<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Every gate event: verified code, walk-in, plate, exit stamp (access.md 2.3).
 * Photo passes the upload pipeline with EXIF GPS stripped and is served via a
 * short-TTL signed URL. `flag` carries the minimal screening subset when present.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('access_code_id')->nullable()->constrained('access_codes')->nullOnDelete();
            $table->foreignId('visitor_id')->nullable()->constrained('visitors')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('direction')->default('in'); // in | out
            $table->string('type');                      // code | qr | walk_in | plate
            $table->string('verdict')->nullable();       // allow | deny
            $table->string('reason')->nullable();
            $table->string('visitor_name')->nullable();
            $table->string('gate')->nullable();
            $table->string('photo_path')->nullable();
            $table->json('flag')->nullable();

            $table->timestamp('entered_at')->nullable();
            $table->timestamp('exited_at')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'direction']);
            $table->index(['estate_id', 'unit_id']);
            $table->index(['estate_id', 'verified_by']);
            $table->index(['estate_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_logs');
    }
};
