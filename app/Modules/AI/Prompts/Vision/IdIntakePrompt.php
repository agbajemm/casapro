<?php

namespace App\Modules\AI\Prompts\Vision;

use App\Modules\AI\Prompts\AbstractPrompt;

/** ID Intake (PLAYBOOK 7A.3). Fast-tier extraction; SmileID remains the authority. */
class IdIntakePrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'id_intake';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Extract fields from the identity document image. This is assistive extraction only;',
            'it is not verification. Return JSON only: {"full_name": string|null,',
            '"document_number": string|null, "expiry": string|null, "has_photo": boolean,',
            '"confidence": number}. Do not guess; use null when unreadable. No text outside JSON.',
        ]);
    }
}
