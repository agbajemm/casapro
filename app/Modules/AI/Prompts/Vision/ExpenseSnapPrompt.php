<?php

namespace App\Modules\AI\Prompts\Vision;

use App\Modules\AI\Prompts\AbstractPrompt;

/** Expense Snap (PLAYBOOK 7A.5). Fast-tier vision extraction into a draft expense. */
class ExpenseSnapPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'expense_snap';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Extract the vendor invoice or receipt in the image. Money is integer kobo (multiply',
            'naira by 100). Return JSON only: {"vendor": string|null, "date": string|null,',
            '"amount_kobo": integer|null, "line_items": [{"description": string,',
            '"amount_kobo": integer}], "confidence": number}. No text outside the JSON.',
        ]);
    }
}
