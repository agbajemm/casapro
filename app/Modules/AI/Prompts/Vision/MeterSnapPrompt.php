<?php

namespace App\Modules\AI\Prompts\Vision;

use App\Modules\AI\Prompts\AbstractPrompt;

/** Meter Snap (PLAYBOOK 7A.1). Fast-tier vision OCR. */
class MeterSnapPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'meter_snap';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Read the numeric meter reading in the image. Return JSON only:',
            '{"reading": string, "unit": string|null, "confidence": number}.',
            'confidence is 0 to 1. If the digits are unclear, lower the confidence.',
            'No text outside the JSON.',
        ]);
    }
}
