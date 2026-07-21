<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Per-estate watchlist (access.md 2.5). A local entry may be promoted to the
 * global network_flags table with a due-process note; `network_flag_id` records
 * the promotion. Advisory only, never an automatic barrier action (SEC-P2-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watchlist_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('subject_type'); // person | plate | phone
            $table->string('name')->nullable();
            $table->string('plate_normalized', 32)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('reason');
            $table->text('due_process_note')->nullable();
            $table->json('categories')->nullable();
            $table->unsignedBigInteger('network_flag_id')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'subject_type']);
            $table->index(['estate_id', 'plate_normalized']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watchlist_entries');
    }
};
