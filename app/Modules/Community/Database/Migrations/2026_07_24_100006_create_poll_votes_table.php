<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Poll ballots (community.md). When the poll is anonymous, voter_id and unit_id
 * are NULL so the ballot cannot be traced to a person; the separate poll_voters
 * marker table still prevents double voting. Non-anonymous polls keep the voter
 * reference for auditability.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->foreignId('option_id')->constrained('poll_options')->cascadeOnDelete();
            $table->foreignId('voter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->index(['estate_id', 'poll_id']);
            $table->index(['poll_id', 'option_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_votes');
    }
};
