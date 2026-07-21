<?php

namespace App\Modules\AI\Services;

use App\Models\User;
use App\Modules\AI\Models\AiAction;
use App\Modules\AI\Support\Redactor;

/**
 * Writes the server-side tool-call audit (ai.md 4, SECURITY.md b6 item 19). Every
 * tool call, permitted or denied, lands here with the actor (the conversation
 * user), redacted inputs, a result summary, latency and tokens. Never exposed to
 * any client.
 */
class AiActionLogger
{
    public function __construct(private Redactor $redactor) {}

    public function log(
        int $estateId,
        ?User $actor,
        string $toolName,
        array $input,
        string $status,
        string $resultSummary,
        int $latencyMs = 0,
        int $tokens = 0,
        ?int $conversationId = null,
        ?int $messageId = null,
    ): AiAction {
        return AiAction::withoutEstateScope()->create([
            'estate_id' => $estateId,
            'conversation_id' => $conversationId,
            'message_id' => $messageId,
            'actor_user_id' => $actor?->id,
            'tool_name' => $toolName,
            'input' => $this->redactor->input($input),
            'result_summary' => $this->redactor->text($resultSummary),
            'status' => $status,
            'latency_ms' => $latencyMs,
            'tokens' => $tokens,
        ]);
    }
}
