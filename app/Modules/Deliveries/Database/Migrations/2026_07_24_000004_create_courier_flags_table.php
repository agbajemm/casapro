<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] A courier flag ties a troublesome rider back to the M2 watchlist / network
 * flags (C5). It never invents a parallel screening store: it references the M2
 * watchlist entry (local) or network flag (cross-estate) that carries the
 * due-process note, and surfaces on the manager board so a flagged courier is
 * visible without an automatic barrier action.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_flags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->string('courier_name')->nullable();
            $table->string('courier_phone')->nullable();
            $table->foreignId('watchlist_entry_id')->nullable()->constrained('watchlist_entries')->nullOnDelete();
            $table->string('network_flag_id')->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['estate_id', 'courier_phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_flags');
    }
};
