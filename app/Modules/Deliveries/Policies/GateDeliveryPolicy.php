<?php

namespace App\Modules\Deliveries\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/**
 * Gate Station delivery panel (deliveries.md 2.2). Security role (plus estate
 * admin/manager) only. The unit picker returns labels only and the board carries no
 * resident PII (SECURITY.md 17.5), so the guard cannot enumerate residents.
 */
class GateDeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function searchUnits(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function logWalkUp(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function arrive(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function custody(User $user): bool
    {
        return Access::operatesGate($user);
    }

    public function handover(User $user): bool
    {
        return Access::operatesGate($user);
    }
}
