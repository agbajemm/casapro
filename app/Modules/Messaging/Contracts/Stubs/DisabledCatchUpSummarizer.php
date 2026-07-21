<?php

namespace App\Modules\Messaging\Contracts\Stubs;

use App\Modules\Messaging\Contracts\CatchUpSummarizer;

/**
 * Default binding until B6 lands the real summarizer (REQUESTS.md). Degrades to
 * the designed disabled state (HTTP 200 status ai_disabled, CONVENTIONS.md).
 */
class DisabledCatchUpSummarizer implements CatchUpSummarizer
{
    public function summarize(int $channelId, array $messages): array
    {
        return [
            'status' => 'ai_disabled',
            'message' => 'Catch me up needs CasaPro Intelligence. Scroll up to read what you missed.',
        ];
    }
}
