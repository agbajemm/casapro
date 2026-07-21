<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;

/** Pledges: any member may pledge; management tracks the list. */
class PledgePolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function create(User $user): bool
    {
        return Access::roleIn($user) !== null;
    }
}
