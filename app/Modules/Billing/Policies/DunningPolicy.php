<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;

/** Dunning approval flow: management; levels 3 to 5 add step-up at the controller. */
class DunningPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function approve(User $user): bool
    {
        return Access::manages($user);
    }

    public function send(User $user): bool
    {
        return Access::manages($user);
    }

    public function create(User $user): bool
    {
        return Access::manages($user);
    }
}
