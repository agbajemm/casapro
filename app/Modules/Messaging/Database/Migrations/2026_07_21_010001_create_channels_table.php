<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M14 channels (ADDENDUM_A A3). [T] tenant-scoped. Types: estate (one default
 * General), building (auto-membership per building), group (interest groups).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('estate_id');
            $table->string('type'); // estate | building | group
            $table->string('name');
            $table->unsignedBigInteger('building_id')->nullable();
            $table->json('settings')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status')->default('active'); // active | archived
            $table->unsignedInteger('slow_mode_seconds')->default(0);
            $table->timestamps();

            $table->index(['estate_id', 'type']);
            $table->index(['estate_id', 'building_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channels');
    }
};
