<?php

namespace App\Modules\AI\Features;

use App\Modules\AI\Prompts\BudgetCopilotPrompt;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\BatchDispatcher;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\JsonExtractor;

/**
 * Budget Copilot (PLAYBOOK 7 feature 5). Deep tier, manager-only, long-TTL cached.
 * Ingests 12 months of expense and vend data and drafts next cycle's budget and a
 * per-unit service charge recommendation with an explainable, resident-showable
 * breakdown. Non-interactive: runs through the batch, defers when capped.
 */
class BudgetCopilot
{
    public function __construct(
        private BudgetCopilotPrompt $prompt,
        private PromptAssembler $assembler,
        private BatchDispatcher $batch,
        private AiGate $gate,
        private JsonExtractor $json,
    ) {}

    /** @return array{available:bool, status?:string, summary?:string, breakdown?:array} */
    public function recommend(int $estateId, array $twelveMonthData): array
    {
        if (! $this->gate->enabled()) {
            return ['available' => false];
        }

        if ($this->gate->shouldDefer('budget_copilot', $estateId)) {
            return ['available' => true, 'status' => 'deferred'];
        }

        $request = $this->assembler->assemble($this->prompt, $estateId, [[
            'role' => 'user',
            'content' => 'Draft next cycle budget from this data (JSON): '.json_encode($twelveMonthData, JSON_UNESCAPED_SLASHES),
        ]]);

        $results = $this->batch->run('budget_copilot', ['main' => $request], $estateId);
        $response = $results['main'] ?? null;

        if (! $response) {
            return ['available' => true, 'status' => 'deferred'];
        }

        return array_merge(['available' => true, 'status' => 'ready'], $this->json->object($response->text()));
    }
}
