<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * [T] Polls / AGM votes (community.md). mode is one_per_unit or one_per_person;
 * anonymous stores ballots without a voter reference. Certification freezes the
 * tally into results_snapshot and records the certifier.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('question');
            $table->string('mode')->default('one_per_person'); // one_per_unit | one_per_person
            $table->boolean('anonymous')->default(false);
            $table->string('status')->default('open'); // open | closed | certified
            $table->dateTime('closes_at')->nullable();
            $table->foreignId('certified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('certified_at')->nullable();
            $table->json('results_snapshot')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'status']);
            $table->index(['estate_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('polls');
    }
};
