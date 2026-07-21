<?php

namespace App\Modules\HQ\Policies;

use App\Models\User;

/**
 * HQ platform policy (core.md 2.1). Deny-by-default; hq_admin only.
 */
class HqFeaturePolicy
{
    public function view(User $user): bool
    {
        return $user->hasRole('hq_admin');
    }

    public function update(User $user): bool
    {
        return $user->hasRole('hq_admin');
    }
}
