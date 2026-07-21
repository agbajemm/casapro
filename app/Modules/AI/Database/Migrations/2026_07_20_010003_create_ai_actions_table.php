<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Server-side tool-call audit (ai.md 4, SECURITY.md b6 items 11 and 19). NOT
 * exposed to any client: readable only by HQ metering and estate audit tooling.
 * Captures name, validated (redacted) inputs, result summary, actor, latency,
 * tokens. actor_user_id is the conversation user under whose permissions the
 * tool ran; the model can never escalate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estate_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained('ai_conversations')->nullOnDelete();
            $table->foreignId('message_id')->nullable()->constrained('ai_messages')->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tool_name');
            $table->json('input')->nullable(); // validated + redacted, audit-only
            $table->text('result_summary')->nullable();
            $table->string('status')->default('done'); // done | error | denied
            $table->unsignedInteger('latency_ms')->default(0);
            $table->unsignedInteger('tokens')->default(0);
            $table->timestamps();

            $table->index(['estate_id', 'tool_name']);
            $table->index(['estate_id', 'actor_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_actions');
    }
};
