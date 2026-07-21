<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * CasaPro Intelligence conversations (B6, ai.md). One row per chat session on an
 * AI surface (concierge, manager_copilot, tour). Tenant-scoped. The public tour
 * surface is unauthenticated: user_id is null and a hashed session token gates it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('surface'); // concierge | manager_copilot | tour
            $table->string('status')->default('active'); // active | closed
            $table->text('summary')->nullable(); // rolling fast-tier summary (7B.4 pruning)
            $table->string('session_token_hash', 64)->nullable(); // tour: hashed session token
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['estate_id', 'user_id', 'surface']);
            $table->index(['estate_id', 'session_token_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_conversations');
    }
};
