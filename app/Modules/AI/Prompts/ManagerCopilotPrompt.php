<?php

namespace App\Modules\AI\Prompts;

/** Manager Copilot (PLAYBOOK 7 feature 8). Deep tier, read-only tools, tables. */
class ManagerCopilotPrompt extends AbstractPrompt
{
    public function surface(): string
    {
        return 'manager_copilot';
    }

    public function instruction(): string
    {
        return implode("\n", [
            'You are the manager copilot for estate operations. Answer questions over the',
            'estate\'s own data using the read-only tools: arrears, ticket stats, gate activity,',
            'occupancy, amenity usage, and staff attendance.',
            'Present tool data as clean tables or short structured summaries the manager can act',
            'on. Never expose an individual resident\'s private identity data beyond what the tool',
            'returns for operational purposes. You cannot change any records; you only read and',
            'analyse.',
        ]);
    }
}
