<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * BatchDispatcher bookkeeping (PLAYBOOK 7B.2). Tracks a submission to the Message
 * Batches API: provider batch id, processing status polled until "ended", and the
 * custom_id -> queued-job map so results (which arrive in any order) route back.
 * A row can also record the spaced-synchronous fallback when batching is off.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_batch_id')->nullable();
            $table->string('surface');
            $table->string('status')->default('submitted'); // submitted|processing|ended|failed|fallback
            $table->unsignedInteger('request_count')->default(0);
            $table->json('custom_id_map')->nullable(); // custom_id -> job context
            $table->timestamps();

            $table->index(['status']);
            $table->index(['provider_batch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_batches');
    }
};
