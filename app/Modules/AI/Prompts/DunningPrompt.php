<?php

namespace App\Modules\AI\Prompts;

/** Collections Agent (PLAYBOOK 7 feature 2). Core tier, batch, 5-level tone ladder. */
class DunningPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'collections';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'You draft a single dunning reminder for one overdue account at a specified tone level',
            '(1 gentle nudge to 5 formal pre-escalation). Rules: never threaten, never disclose the',
            'debt to any third party, always keep it respectful, always reference that a payment',
            'link and statement are attached. Use the estate voice.',
            'Return JSON only: {"subject": string, "body": string}. No prose outside the JSON.',
        ]);
    }
}
