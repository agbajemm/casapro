<?php

namespace App\Modules\AI\Prompts\Vision;

use App\Modules\AI\Prompts\AbstractPrompt;

/** Inspection Comparator (PLAYBOOK 7 feature 6, 7A.4). Core-tier paired-room vision. */
class InspectionComparatorPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'inspection_comparator';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Compare the move-in and move-out photos of the same room. Identify condition changes.',
            'This is an AI-assisted assessment, subject to manager confirmation; never final.',
            'Money is integer kobo. Return JSON only: {"room": string, "findings": [{"item": string,',
            '"condition_change": string, "severity": "minor"|"moderate"|"major",',
            '"suggested_deduction_min_kobo": integer, "suggested_deduction_max_kobo": integer}],',
            '"confidence": number}. No text outside the JSON.',
        ]);
    }
}
