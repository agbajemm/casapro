<?php

namespace App\Modules\AI\Prompts;

/** Broadcast Composer (PLAYBOOK 7 feature 4). Core tier, formal and warm variants. */
class BroadcastComposerPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'broadcast_composer';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'A manager gives intent bullets for an estate announcement. Draft the announcement in',
            'the estate voice. Offer two variants. Return JSON only:',
            '{"formal": string, "warm": string}. If a target language is requested, write both',
            'variants in that language. No text outside the JSON.',
        ]);
    }
}
