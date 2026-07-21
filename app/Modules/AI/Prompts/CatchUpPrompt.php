<?php

namespace App\Modules\AI\Prompts;

/**
 * "Catch me up" channel summary (ADDENDUM_A A2, B8 CatchUpSummarizer seam).
 * Fast tier: routed via the 'triage' surface. Message content reaches AI only
 * through this explicit flow (checklist 14); the transcript arrives as a lean DTO.
 */
class CatchUpPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'triage';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Summarise, in 3 to 5 short sentences, what a resident missed in this estate',
            'community channel. Focus on decisions, action items, dates, and anything needing a',
            'reply. Neutral, factual tone. Do not invent detail beyond the messages provided and',
            'do not include any personal contact details or secrets. Plain text only.',
        ]);
    }
}
