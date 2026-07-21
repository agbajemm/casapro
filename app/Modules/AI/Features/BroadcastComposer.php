<?php

namespace App\Modules\AI\Features;

use App\Modules\AI\Prompts\BroadcastComposerPrompt;
use App\Modules\AI\Services\AiCache;
use App\Modules\AI\Services\AiGate;
use App\Modules\AI\Services\ClaudeClient;
use App\Modules\AI\Services\PromptAssembler;
use App\Modules\AI\Support\JsonExtractor;

/**
 * Broadcast Composer (PLAYBOOK 7 feature 4). The B4 `ai-draft` seam: manager
 * gives intent bullets, model drafts the announcement in estate voice with formal
 * and warm variants, translating on request. Deterministic per (bullets +
 * language), so cached. Degrades to unavailable when AI is off.
 */
class BroadcastComposer
{
    public function __construct(
        private BroadcastComposerPrompt $prompt,
        private PromptAssembler $assembler,
        private ClaudeClient $client,
        private AiCache $cache,
        private AiGate $gate,
        private JsonExtractor $json,
    ) {}

    /** @return array{available:bool, formal?:string, warm?:string} */
    public function draft(int $estateId, array $bullets, ?string $language = null): array
    {
        if (! $this->gate->enabled()) {
            return ['available' => false];
        }

        $intent = implode("\n", array_map(fn ($b) => '- '.$b, $bullets));
        $ask = 'Draft the announcement from these intent bullets:'."\n".$intent;
        if ($language) {
            $ask .= "\nWrite both variants in: ".$language;
        }

        $model = $this->gate->modelFor('broadcast_composer', $estateId);

        $value = $this->cache->remember(
            $estateId,
            $model,
            $this->prompt->version(),
            $intent.'|'.($language ?? 'default'),
            fn () => $this->json->object(
                $this->client->message(
                    $this->assembler->assemble($this->prompt, $estateId, [['role' => 'user', 'content' => $ask]])
                )->text()
            ),
        );

        return array_merge(['available' => true], $value);
    }
}
