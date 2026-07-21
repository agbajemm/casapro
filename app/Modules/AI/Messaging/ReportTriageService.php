<?php

namespace App\Modules\AI\Messaging;

use App\Modules\AI\Prompts\MessageReportTriagePrompt;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\BatchDispatcher;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\JsonExtractor;
use App\Modules\Messaging\Contracts\ReportTriage;
use App\Support\Tenancy\TenantContext;

/**
 * B6's real implementation of B8's ReportTriage seam (ADDENDUM_A A2). Fast tier,
 * routed through the BatchDispatcher (half price, non-interactive). The moderation
 * queue never blocks on AI: with no key it returns the identical ai_disabled
 * state, and a deferred batch returns a pending state.
 */
class ReportTriageService implements ReportTriage
{
    public function __construct(
        private MessageReportTriagePrompt $prompt,
        private PromptAssembler $assembler,
        private BatchDispatcher $batch,
        private AiGate $gate,
        private JsonExtractor $json,
        private TenantContext $tenant,
    ) {}

    public function classify(string $body, string $reason): array
    {
        if (! $this->gate->enabled()) {
            return ['status' => 'ai_disabled'];
        }

        $estateId = (int) $this->tenant->id();

        $request = $this->assembler->assemble($this->prompt, $estateId, [[
            'role' => 'user',
            'content' => "Reported message:\n".$body."\n\nReporter reason:\n".$reason,
        ]]);

        $results = $this->batch->run('triage', ['main' => $request], $estateId);
        $response = $results['main'] ?? null;

        if (! $response) {
            return ['status' => 'pending'];
        }

        $parsed = $this->json->object($response->text());

        return [
            'status' => 'ready',
            'category' => $parsed['category'] ?? 'other',
            'severity' => $parsed['severity'] ?? 'low',
        ];
    }
}
