<?php

namespace App\Modules\AI\Prompts\Vision;

use App\Modules\AI\Prompts\AbstractPrompt;

/** Plate Glance (PLAYBOOK 7A.2). Fast-tier vision plate read; guard confirms. */
class PlateGlancePrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'plate_glance';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Read the vehicle number plate in the image. Return JSON only:',
            '{"plate": string, "confidence": number}. confidence is 0 to 1.',
            'The system never opens a barrier on this reading; a guard confirms. No text outside JSON.',
        ]);
    }
}
