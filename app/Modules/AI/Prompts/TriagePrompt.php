<?php

namespace App\Modules\AI\Prompts;

/** Ticket Triage (PLAYBOOK 7 feature 3). Fast tier, JSON classification. */
class TriagePrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'triage';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Classify an estate maintenance ticket. Return JSON only:',
            '{"category": string, "priority": "low"|"normal"|"high"|"emergency",',
            '"likely_asset": string|null, "suggested_assignee": string|null,',
            '"emergency": boolean, "draft_response": string}.',
            'Flag emergency true only for water flooding, fire, or a lift with a person inside.',
            'draft_response is a brief first reply to the reporter. No text outside the JSON.',
        ]);
    }
}
