<?php

namespace App\Modules\AI\Features;

use App\Modules\AI\Prompts\TriagePrompt;
use App\Modules\AI\Services\AiCache;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\ClaudeClient;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\JsonExtractor;

/**
 * Ticket Triage (PLAYBOOK 7 feature 3). Fast-tier classification on ticket create:
 * category, priority, likely asset, suggested assignee, a draft first response,
 * and an emergency flag routed to SOS. Deterministic per ticket text, so results
 * are cached (7B.6). Returns a null-ish safe default when AI is off.
 */
class TicketTriage
{
    public function __construct(
        private TriagePrompt $prompt,
        private PromptAssembler $assembler,
        private ClaudeClient $client,
        private AiCache $cache,
        private AiGate $gate,
        private JsonExtractor $json,
    ) {}

    /** @return array{available:bool, category?:string, priority?:string, emergency?:bool, draft_response?:string} */
    public function classify(int $estateId, string $title, string $description): array
    {
        if (! $this->gate->enabled()) {
            return ['available' => false];
        }

        $input = $title."\n".$description;
        $model = $this->gate->modelFor('triage', $estateId);

        $value = $this->cache->remember(
            $estateId,
            $model,
            $this->prompt->version(),
            $input,
            function () use ($estateId, $input) {
                $request = $this->assembler->assemble($this->prompt, $estateId, [
                    ['role' => 'user', 'content' => 'Classify this ticket:'."\n".$input],
                ]);

                return $this->json->object($this->client->message($request)->text());
            },
        );

        return array_merge(['available' => true], $value);
    }
}
