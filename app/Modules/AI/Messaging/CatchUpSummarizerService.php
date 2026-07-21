<?php

namespace App\Modules\AI\Messaging;

use App\Modules\AI\Prompts\CatchUpPrompt;
use App\Modules\AI\Services\AiCache;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\ClaudeClient;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\Messaging\Contracts\CatchUpSummarizer;
use App\Support\Tenancy\TenantContext;

/**
 * B6's real implementation of B8's CatchUpSummarizer seam (ADDENDUM_A A2, 7B).
 * Fast tier, lean message DTO in, ai_cache keyed on channel + message range so the
 * same window is never summarised twice. The ai_disabled degradation is kept byte
 * identical to B8's disabled stub so the UI branch does not change.
 */
class CatchUpSummarizerService implements CatchUpSummarizer
{
    public function __construct(
        private CatchUpPrompt $prompt,
        private PromptAssembler $assembler,
        private ClaudeClient $client,
        private AiCache $cache,
        private AiGate $gate,
        private TenantContext $tenant,
    ) {}

    public function summarize(int $channelId, array $messages): array
    {
        if (! $this->gate->enabled()) {
            // Identical to DisabledCatchUpSummarizer (CONVENTIONS.md ai_disabled).
            return [
                'status' => 'ai_disabled',
                'message' => 'Catch me up needs CasaPro Intelligence. Scroll up to read what you missed.',
            ];
        }

        if (empty($messages)) {
            return ['status' => 'ready', 'summary' => 'Nothing new to catch up on.'];
        }

        $estateId = (int) $this->tenant->id();
        $model = $this->gate->modelFor('triage', $estateId);

        $first = $messages[0]['at'] ?? '';
        $last = $messages[count($messages) - 1]['at'] ?? '';
        $rangeKey = $channelId.'|'.$first.'|'.$last.'|'.count($messages);

        $value = $this->cache->remember(
            $estateId,
            $model,
            $this->prompt->version(),
            $rangeKey,
            function () use ($estateId, $messages) {
                $transcript = collect($messages)
                    ->map(fn ($m) => ($m['sender'] ?? 'Someone').': '.($m['body'] ?? ''))
                    ->implode("\n");

                $request = $this->assembler->assemble($this->prompt, $estateId, [
                    ['role' => 'user', 'content' => "Catch me up on these messages:\n".$transcript],
                ]);

                return ['summary' => $this->client->message($request)->text()];
            },
        );

        return ['status' => 'ready', 'summary' => $value['summary']];
    }
}
