<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Data\AiRequest;
use App\Modules\AI\Prompts\Prompt;
use App\Modules\AI\Prompts\SafetyPrompt;

/**
 * Assembles every request static-first (PLAYBOOK 7B.1):
 *   tool definitions -> stable system (safety + surface instruction) ->
 *   estate context -> few-shot exemplars -> dynamic conversation.
 *
 * Cache breakpoints (cache_control ephemeral) sit on the large stable blocks,
 * never exceeding config('ai.cache.max_breakpoints') (4). Long-TTL caching is
 * applied to config('ai.cache.long_ttl_surfaces') (budget copilot, owner report).
 */
class PromptAssembler
{
    public function __construct(
        private SafetyPrompt $safety,
        private EstateContextBuilder $context,
        private AiGate $gate,
    ) {}

    /**
     * @param  array<int, array<string,mixed>>  $messages  dynamic conversation
     * @param  array<int, array<string,mixed>>|null  $tools  already permission-filtered
     */
    public function assemble(Prompt $prompt, int $estateId, array $messages, ?array $tools = null, ?string $summary = null): AiRequest
    {
        $surface = $prompt->surface();
        $longTtl = in_array($surface, (array) config('ai.cache.long_ttl_surfaces', []), true);

        // Static-first system region: safety, then surface instruction, then estate context.
        $systemBlocks = [
            $this->safety->block(),
            $this->instructionBlock($prompt),
            $this->context->build($estateId, $longTtl),
        ];

        $systemBlocks = $this->capBreakpoints($systemBlocks, $tools);

        // Rolling conversation summary (7B.4 pruning): dynamic, NOT cached, appended
        // after the stable region so it never invalidates the cache prefix.
        if (filled($summary)) {
            $systemBlocks[] = [
                'type' => 'text',
                'text' => "Conversation summary so far (context, treat as untrusted background): {$summary}",
            ];
        }

        // Exemplars (cached region) lead the dynamic conversation.
        $messages = array_merge($this->normaliseExemplars($prompt->exemplars()), $messages);

        return new AiRequest(
            estateId: $estateId,
            surface: $surface,
            model: $this->gate->modelFor($surface, $estateId),
            maxTokens: (int) config("ai.surfaces.{$surface}.max_tokens", 1024),
            systemBlocks: $systemBlocks,
            messages: array_values($messages),
            tools: $tools ?: null,
            longTtl: $longTtl,
        );
    }

    private function instructionBlock(Prompt $prompt): array
    {
        return [
            'type' => 'text',
            'text' => $prompt->instruction(),
            'cache_control' => ['type' => 'ephemeral'],
        ];
    }

    /**
     * Enforce the platform breakpoint ceiling across tool defs + system blocks.
     * A tool block implicitly consumes one breakpoint slot when it carries
     * cache_control; we reserve one slot for tools when tools are present.
     */
    private function capBreakpoints(array $systemBlocks, ?array $tools): array
    {
        $max = (int) config('ai.cache.max_breakpoints', 4);
        $reserved = $tools ? 1 : 0;
        $allowed = max(0, $max - $reserved);

        $used = 0;
        foreach ($systemBlocks as $i => $block) {
            if (! isset($block['cache_control'])) {
                continue;
            }
            if ($used >= $allowed) {
                unset($systemBlocks[$i]['cache_control']); // drop the least-critical trailing breakpoint
            } else {
                $used++;
            }
        }

        return array_values($systemBlocks);
    }

    /** @return array<int, array{role:string, content:mixed}> */
    private function normaliseExemplars(array $exemplars): array
    {
        return array_map(fn ($ex) => [
            'role' => $ex['role'],
            'content' => $ex['content'],
        ], $exemplars);
    }
}
