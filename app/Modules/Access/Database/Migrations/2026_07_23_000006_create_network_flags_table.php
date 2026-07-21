<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [G] Global cross-estate network flags (access.md 2.5, GLOBAL_TABLES.md). NOT a
 * tenant table: it is deliberately estate-agnostic so screening can surface a flag
 * shared by another estate. Off the BelongsToEstate trait. Subject identifiers are
 * kept minimal; the due-process note is the reviewable justification. A flag is
 * advisory only, never an automatic block (SEC-P2-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('network_flags', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 32)->unique(); // nf_...
            $table->foreignId('shared_by_estate_id')->constrained('estates')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('subject_type'); // person | plate | phone
            $table->string('name')->nullable();
            $table->string('plate_normalized', 32)->nullable();
            $table->string('phone', 20)->nullable();
            $table->json('categories')->nullable();
            $table->text('due_process_note');
            $table->timestamps();

            $table->index('plate_normalized');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_flags');
    }
};
