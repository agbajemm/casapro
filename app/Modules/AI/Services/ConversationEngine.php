<?php

namespace App\Modules\AI\Services;

use App\Models\User;
use App\Modules\AI\Jobs\SummarizeConversation;
use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Models\AiMessage;
use App\Modules\AI\Prompts\ConciergePrompt;
use App\Modules\AI\Prompts\ManagerCopilotPrompt;
use App\Modules\AI\Prompts\Prompt;
use App\Modules\AI\Prompts\TourConciergePrompt;
use App\Modules\AI\Support\Redactor;
use App\Modules\AI\Tools\ToolRegistry;
use App\Modules\AI\Tools\ToolRunner;

/**
 * Drives one interactive conversation turn for the concierge, manager copilot and
 * tour surfaces: assemble static-first, run the capped tool loop, stream deltas
 * and tool frames per CONVENTIONS.md, persist redacted turns, prune context (last
 * N verbatim turns plus a rolling summary), and hand back the terminal usage plus
 * any money-intent deep link. Tools run through ToolRunner under the caller's
 * permissions; the model never escalates.
 */
class ConversationEngine
{
    public function __construct(
        private PromptAssembler $assembler,
        private ClaudeClient $client,
        private ToolRegistry $registry,
        private ToolRunner $runner,
        private AiGate $gate,
        private Redactor $redactor,
    ) {}

    /**
     * @param  callable(string $event, array $data): void  $emit
     */
    public function respond(AiConversation $conversation, string $userText, ?User $caller, callable $emit): AiMessage
    {
        $estateId = (int) $conversation->estate_id;
        $surface = $conversation->surface;
        $prompt = $this->promptFor($surface);

        $this->storeMessage($conversation, 'user', $userText, []);

        $historyMessages = $this->verbatimMessages($conversation);

        $tools = $this->registry->available($surface, $caller, $estateId);
        $definitions = $tools ? $this->registry->definitions($tools) : null;

        $request = $this->assembler->assemble($prompt, $estateId, $historyMessages, $definitions, $conversation->summary);

        $deepLink = null;
        $toolsUsed = [];

        $executor = function (string $name, array $input, string $id) use ($emit, $surface, $caller, $estateId, $conversation, &$deepLink, &$toolsUsed) {
            $emit('tool', ['name' => $name, 'status' => 'running']);

            $result = $this->runner->run($surface, $name, $input, $caller, $estateId, (int) $conversation->id);

            $status = $result->ok ? 'done' : 'error';
            $emit('tool', ['name' => $name, 'status' => $status]);
            $toolsUsed[] = ['name' => $name, 'status' => $status];

            if ($result->deepLink) {
                $deepLink = $result->deepLink;
            }

            return ['content' => $result->toModelContent(), 'is_error' => ! $result->ok];
        };

        $response = $this->client->converse($request, $executor, $emit);

        $meta = [
            'model' => $request->model,
            'degraded' => $this->gate->isDegraded($prompt->surface(), $estateId),
        ];
        if ($deepLink) {
            $meta['deep_link'] = $deepLink;
        }

        $assistant = $this->storeMessage(
            $conversation,
            'assistant',
            $response->text(),
            $toolsUsed,
            $meta,
            (int) ($response->usage()['input_tokens'] ?? 0),
            (int) ($response->usage()['output_tokens'] ?? 0),
        );

        $done = ['usage' => $this->leanUsage($response->usage()), 'message_id' => 'am_'.$assistant->id];
        if ($deepLink) {
            $done['deep_link'] = $deepLink;
        }
        $emit('done', $done);

        $this->maybeSummarize($conversation);

        return $assistant;
    }

    private function promptFor(string $surface): Prompt
    {
        return match ($surface) {
            'manager_copilot' => app(ManagerCopilotPrompt::class),
            'tour' => app(TourConciergePrompt::class),
            default => app(ConciergePrompt::class),
        };
    }

    /** Last N verbatim turns as {role, content} (7B.4 context pruning). */
    private function verbatimMessages(AiConversation $conversation): array
    {
        $turns = (int) config('ai.limits.conversation_verbatim_turns', 8);

        return $conversation->messages()
            ->latest('id')
            ->limit($turns * 2)
            ->get()
            ->sortBy('id')
            ->map(fn (AiMessage $m) => ['role' => $m->role, 'content' => (string) $m->text])
            ->values()
            ->all();
    }

    private function storeMessage(AiConversation $conversation, string $role, string $text, array $tools, array $meta = [], int $inputTokens = 0, int $outputTokens = 0): AiMessage
    {
        return $conversation->messages()->create([
            'estate_id' => $conversation->estate_id,
            'role' => $role,
            'text' => $this->redactor->text($text), // secrets/PII stripped from stored logs
            'tools' => $tools ?: null,
            'meta' => $meta ?: null,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
        ]);
    }

    private function leanUsage(array $usage): array
    {
        return [
            'input_tokens' => (int) ($usage['input_tokens'] ?? 0),
            'output_tokens' => (int) ($usage['output_tokens'] ?? 0),
        ];
    }

    private function maybeSummarize(AiConversation $conversation): void
    {
        $verbatim = (int) config('ai.limits.conversation_verbatim_turns', 8);

        if ($conversation->messages()->count() > $verbatim * 2) {
            SummarizeConversation::dispatch($conversation->id, $conversation->estate_id);
        }
    }
}
