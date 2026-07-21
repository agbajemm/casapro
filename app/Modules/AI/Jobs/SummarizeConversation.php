<?php

namespace App\Modules\AI\Jobs;

use App\Modules\AI\Data\AiRequest;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Prompts\ConversationSummaryPrompt;
use App\Modules\AI\Prompts\SafetyPrompt;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\ClaudeClient;
use App\Modules\AI\Support\Redactor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Rolling fast-tier conversation summary (PLAYBOOK 7B.4). Queued: older turns are
 * folded into ai_conversations.summary so the payload stays lean. No-op when AI is
 * off. Uses the fast model explicitly (cheapest tier for summarisation).
 */
class SummarizeConversation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $conversationId, public int $estateId) {}

    public function handle(ClaudeClient $client, AiGate $gate, ConversationSummaryPrompt $prompt, SafetyPrompt $safety, Redactor $redactor): void
    {
        if (! $gate->enabled()) {
            return;
        }

        $conversation = AiConversation::withoutEstateScope()->find($this->conversationId);
        if (! $conversation) {
            return;
        }

        $transcript = $conversation->messages()
            ->orderBy('id')
            ->get()
            ->map(fn ($m) => strtoupper($m->role).': '.$m->text)
            ->implode("\n");

        $request = new AiRequest(
            estateId: $this->estateId,
            surface: 'concierge',
            model: (string) config('ai.models.fast'),
            maxTokens: 512,
            systemBlocks: [$safety->block(), $prompt->block()],
            messages: [['role' => 'user', 'content' => "Summarise:\n".$transcript]],
        );

        $summary = $client->message($request)->text();

        $conversation->update(['summary' => $redactor->text($summary)]);
    }
}
