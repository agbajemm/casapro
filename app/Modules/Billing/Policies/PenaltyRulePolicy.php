<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;

/** Read-only penalty rule config, visible to any active estate member. */
class PenaltyRulePolicy
{
    public function viewAny(User $user): bool
    {
        return Access::roleIn($user) !== null;
    }
}
