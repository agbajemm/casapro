<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Per-estate delivery settings (deliveries.md 2.3, 3.7). One row per estate.
 * `auto_release_to_staff` is a per-resident standing-policy surface (residents set
 * their own occupancy ids; the manager toggle only enables the capability
 * estate-wide, never a guard default). `locker_mode` mirrors the LockerDriver
 * config and stays "disabled" until hardware is installed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->boolean('custody_enabled')->default(true);
            $table->unsignedInteger('food_priority_window_minutes')->default(45);
            $table->json('auto_release_to_staff')->nullable(); // {enabled:bool, occupancy_ids:int[]}
            $table->string('locker_mode')->default('disabled');
            $table->timestamps();

            $table->unique('estate_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_settings');
    }
};
