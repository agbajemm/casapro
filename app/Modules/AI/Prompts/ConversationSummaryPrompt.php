<?php

namespace App\Modules\AI\Prompts;

/** Fast-tier rolling summary for context pruning (PLAYBOOK 7B.4). */
class ConversationSummaryPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'concierge';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'Summarise the conversation so far in 4 to 6 short sentences: the resident\'s goals,',
            'facts established, actions taken (codes, tickets, bookings), and anything still open.',
            'Plain text only. Do not include any secret values such as access codes or passwords.',
        ]);
    }
}
