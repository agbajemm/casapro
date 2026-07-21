<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/** Promoting a local entry to the global network is estate_admin only, step-up gated. */
class NetworkFlagPolicy
{
    public function share(User $user): bool
    {
        return Access::hasRole($user, ['estate_admin']);
    }
}
