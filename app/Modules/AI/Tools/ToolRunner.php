<?php

namespace App\Modules\AI\Tools;

use App\Models\User;
use App\Modules\AI\Data\ToolResult;
use App\Modules\AI\Services\AiActionLogger;
use Illuminate\Support\Facades\Validator;

/**
 * Executes a single tool_use under the caller's permissions with server-side
 * schema validation and full audit (SECURITY.md b6 items 2, 5, 6, 19). The model
 * can never escalate: a tool not permitted for the caller resolves to null and is
 * refused; invalid inputs are rejected, never passed through; every call is
 * logged to ai_actions. Returns a lean ToolResult the loop turns into a
 * tool_result content block.
 */
class ToolRunner
{
    public function __construct(
        private ToolRegistry $registry,
        private AiActionLogger $audit,
    ) {}

    public function run(
        string $surface,
        string $toolName,
        array $rawInput,
        User $user,
        int $estateId,
        ?int $conversationId = null,
    ): ToolResult {
        $started = microtime(true);
        $tool = $this->registry->resolve($surface, $toolName, $user, $estateId);

        // Not permitted or unknown for this caller: refuse, log, surface as tool error.
        if (! $tool) {
            $this->audit->log($estateId, $user, $toolName, $rawInput, 'denied', 'Tool not permitted for caller', $this->elapsed($started), 0, $conversationId);

            return ToolResult::fail('That action is not available to you.');
        }

        // Server-side schema validation; invalid input is rejected, never repaired blindly.
        $validator = Validator::make($rawInput, $tool->rules());
        if ($validator->fails()) {
            $this->audit->log($estateId, $user, $toolName, $rawInput, 'error', 'Validation failed: '.$validator->errors()->first(), $this->elapsed($started), 0, $conversationId);

            return ToolResult::fail('Invalid input: '.$validator->errors()->first());
        }

        $input = $validator->validated();

        $result = $tool->execute($user, $estateId, $input);

        $this->audit->log(
            $estateId,
            $user,
            $toolName,
            $input,
            $result->ok ? 'done' : 'error',
            $result->summary ?: ($result->error ?? ''),
            $this->elapsed($started),
            0,
            $conversationId,
        );

        return $result;
    }

    private function elapsed(float $started): int
    {
        return (int) round((microtime(true) - $started) * 1000);
    }
}
