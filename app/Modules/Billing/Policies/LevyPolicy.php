<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;

/** Levies: members read; management creates. */
class LevyPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::roleIn($user) !== null;
    }

    public function view(User $user): bool
    {
        return Access::roleIn($user) !== null;
    }

    public function create(User $user): bool
    {
        return Access::manages($user);
    }
}
