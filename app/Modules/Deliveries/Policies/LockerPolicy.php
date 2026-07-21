<?php

namespace App\Modules\Deliveries\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/**
 * SCAFFOLD locker endpoints (deliveries.md 2.4). Security role only, same as the rest
 * of the gate panel. Inert until a real LockerDriver is configured.
 */
class LockerPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function assign(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function release(User $user): bool
    {
        return Access::operatesGate($user);
    }
}
