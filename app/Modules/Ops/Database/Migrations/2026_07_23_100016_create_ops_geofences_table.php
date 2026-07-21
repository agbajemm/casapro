<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Estate geofence perimeter for server-side clock-in verification (ops.md,
 * checklist item 4). One row per estate: a centre point plus a radius in metres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ops_geofences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->decimal('center_lat', 10, 7);
            $table->decimal('center_lng', 10, 7);
            $table->unsignedInteger('radius_m')->default(300);
            $table->timestamps();

            $table->unique('estate_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ops_geofences');
    }
};
