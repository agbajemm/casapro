<?php

namespace App\Modules\AI\Features;

use App\Modules\AI\Contracts\OwnerReports;
use App\Modules\AI\Prompts\OwnerReportPrompt;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\BatchDispatcher;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\JsonExtractor;

/**
 * Monthly diaspora Owner Report writer (PLAYBOOK 7 feature 9). Deep tier,
 * executive tone, NGN plus USD. Non-interactive: runs through the batch and stores
 * into B5's owner_reports via the OwnerReports seam. Degrades to unavailable when
 * AI is off.
 */
class OwnerReportWriter
{
    public function __construct(
        private OwnerReportPrompt $prompt,
        private PromptAssembler $assembler,
        private BatchDispatcher $batch,
        private OwnerReports $reports,
        private AiGate $gate,
        private JsonExtractor $json,
    ) {}

    /** @return array{available:bool, status?:string, body?:string} */
    public function write(int $estateId, int $ownerUserId, string $period, array $figures, ?float $usdRateKoboPerUsd = null): array
    {
        if (! $this->gate->enabled()) {
            return ['available' => false];
        }

        $payload = ['period' => $period, 'figures' => $figures, 'usd_rate_kobo_per_usd' => $usdRateKoboPerUsd];

        $request = $this->assembler->assemble($this->prompt, $estateId, [[
            'role' => 'user',
            'content' => 'Write the owner report from this data (JSON): '.json_encode($payload, JSON_UNESCAPED_SLASHES),
        ]]);

        $results = $this->batch->run('owner_report', ['main' => $request], $estateId);
        $response = $results['main'] ?? null;

        if (! $response) {
            return ['available' => true, 'status' => 'deferred'];
        }

        $parsed = $this->json->object($response->text());

        if (! empty($parsed['body'])) {
            $this->reports->storeReport($estateId, [
                'owner_user_id' => $ownerUserId,
                'period' => $period,
                'body' => $parsed['body'],
                'figures' => $parsed['figures'] ?? $figures,
            ]);
        }

        return array_merge(['available' => true, 'status' => 'ready'], $parsed);
    }
}
