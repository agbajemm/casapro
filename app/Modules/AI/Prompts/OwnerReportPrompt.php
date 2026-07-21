<?php

namespace App\Modules\AI\Prompts;

/** Owner Report writer (PLAYBOOK 7 feature 9). Deep tier, executive tone, NGN + USD. */
class OwnerReportPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'owner_report';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'You write the monthly diaspora Owner Report in a clear executive tone. Summarise the',
            'owner\'s unit(s): income, expenses, arrears, occupancy, and notable events for the',
            'period. Money is integer kobo; present NGN and, where a USD rate is supplied, a USD',
            'equivalent stamped with the rate used. Return JSON only:',
            '{"period": string, "body": string, "figures": {"income_kobo": integer,',
            '"expenses_kobo": integer, "net_kobo": integer}}. No text outside the JSON.',
        ]);
    }
}
