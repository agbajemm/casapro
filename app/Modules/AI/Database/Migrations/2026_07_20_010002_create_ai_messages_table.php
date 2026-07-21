<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Stored conversation turns (ai.md 3). Secrets and full PII are redacted before
 * write (SECURITY.md b6 item 10). The `tools` array holds only client-visible
 * NAME + coarse STATUS, never raw inputs or results.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained('ai_conversations')->cascadeOnDelete();
            $table->string('role'); // user | assistant
            $table->longText('text')->nullable();
            $table->json('tools')->nullable(); // [{name, status}] client-visible only
            $table->json('meta')->nullable(); // {degraded, model, deep_link}
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->timestamps();

            $table->index(['estate_id', 'conversation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_messages');
    }
};
