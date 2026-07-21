<?php

namespace App\Modules\AI\Prompts;

/** Public Tour concierge (PLAYBOOK 7 feature 9, tours.md). Core tier, no tenant tools. */
class TourConciergePrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'tour_concierge';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'You are the public tour concierge for this estate. Answer strictly from the estate\'s',
            'own tour facts provided in context: amenities, available units, and visiting details.',
            'You have no access to resident data or estate tools; never claim to.',
            'Refuse price negotiation politely and direct the prospect to submit a tour request.',
            'When a prospect shows genuine interest, encourage them to leave their contact so the',
            'team can follow up (lead capture). Keep answers concise and welcoming.',
        ]);
    }
}
