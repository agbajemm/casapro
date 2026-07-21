<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Poll has-voted markers (community.md). Separate from the ballot table so an
 * anonymous poll can prevent double voting without linking the ballot to a voter.
 * voter_hash is unit:{id} or user:{id}; the (poll_id, voter_hash) unique index is
 * the double-vote backstop behind the application row lock.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poll_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
            $table->string('voter_hash');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->unique(['poll_id', 'voter_hash']);
            $table->index(['estate_id', 'poll_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poll_voters');
    }
};
