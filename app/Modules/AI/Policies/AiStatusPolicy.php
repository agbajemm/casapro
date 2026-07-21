<?php

namespace App\Modules\AI\Policies;

use App\Models\User;

/**
 * ai.md: GET /ai/status. Any authenticated estate member may read their estate's
 * AI status. Membership itself is enforced upstream by ResolveEstate.
 */
class AiStatusPolicy
{
    public function view(User $user): bool
    {
        return true;
    }
}
