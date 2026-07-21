<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/** Gate Station operations are the security role (plus management). */
class GatePolicy
{
    public function verify(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function lookup(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function logWalkIn(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function logExit(User $user): bool
    {
        return Access::operatesGate($user);
    }
}
