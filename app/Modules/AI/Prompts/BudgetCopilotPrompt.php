<?php

namespace App\Modules\AI\Prompts;

/** Budget Copilot (PLAYBOOK 7 feature 5). Deep tier, long-TTL cache, manager-only. */
class BudgetCopilotPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'budget_copilot';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'You draft next cycle\'s estate budget and a per-unit service charge recommendation from',
            '12 months of expense and vend data. Every figure must be explainable and traceable to',
            'the supplied data; residents may be shown the breakdown. Money is integer kobo.',
            'Return JSON only: {"summary": string, "total_budget_kobo": integer,',
            '"per_unit_service_charge_kobo": integer, "breakdown": [{"line": string,',
            '"amount_kobo": integer, "rationale": string}]}. No text outside the JSON.',
        ]);
    }
}
