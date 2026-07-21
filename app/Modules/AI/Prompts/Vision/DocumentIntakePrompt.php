<?php

namespace App\Modules\AI\Prompts\Vision;

use App\Modules\AI\Prompts\AbstractPrompt;

/** Document Intake (PLAYBOOK 7A.6). Core-tier extraction of a tenancy agreement. */
class DocumentIntakePrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'document_intake';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Extract key terms from the tenancy agreement image or PDF page. Money is integer kobo.',
            'Return JSON only: {"parties": [string], "unit": string|null,',
            '"rent_amount_kobo": integer|null, "rent_frequency": string|null,',
            '"start_date": string|null, "due_dates": [string], "confidence": number}.',
            'Use null when a field is not present. No text outside the JSON.',
        ]);
    }
}
