<?php

namespace App\Modules\AI\Features;

use App\Modules\AI\Contracts\AnomalySignals;
use App\Modules\AI\Prompts\AnomalySentinelPrompt;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\BatchDispatcher;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\JsonExtractor;

/**
 * Anomaly Sentinel (PLAYBOOK 7 feature 7). Daily batch brief over supplied signals
 * (duplicate invoices, vend/diesel spikes, gate oddities, reconciliation
 * mismatches), delivered in-app and by email to estate admins. Degrades to
 * unavailable when AI is off; the signal collection itself still runs.
 */
class AnomalySentinel
{
    public function __construct(
        private AnomalySignals $signals,
        private AnomalySentinelPrompt $prompt,
        private PromptAssembler $assembler,
        private BatchDispatcher $batch,
        private AiGate $gate,
        private JsonExtractor $json,
    ) {}

    /** @return array{available:bool, headline?:string, items?:array} */
    public function brief(int $estateId): array
    {
        $signals = $this->signals->collect($estateId);

        if (! $this->gate->enabled()) {
            return ['available' => false, 'signals' => $signals];
        }

        $hasAny = collect($signals)->flatten(1)->isNotEmpty();
        if (! $hasAny) {
            return ['available' => true, 'headline' => 'No anomalies detected today.', 'items' => []];
        }

        $request = $this->assembler->assemble($this->prompt, $estateId, [[
            'role' => 'user',
            'content' => 'Write the morning brief from these signals (JSON): '.json_encode($signals, JSON_UNESCAPED_SLASHES),
        ]]);

        $results = $this->batch->run('anomaly_sentinel', ['main' => $request], $estateId);
        $response = $results['main'] ?? null;

        if (! $response) {
            return ['available' => true, 'status' => 'deferred'];
        }

        return array_merge(['available' => true], $this->json->object($response->text()));
    }
}
