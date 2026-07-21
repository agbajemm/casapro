<?php

namespace App\Modules\Diaspora\Policies;

use App\Models\User;
use App\Modules\Identity\Models\Unit;
use App\Modules\Shortlet\Support\Access;

/**
 * The owner surface is read-only aggregation scoped to units the caller holds an
 * active owner occupancy on (IDOR is the primary risk here). Managers may also
 * view for support.
 */
class OwnerDashboardPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::memberOf($user);
    }

    public function view(User $user, Unit $unit): bool
    {
        return Access::manages($user) || Access::ownsUnit($user, $unit->id);
    }
}
