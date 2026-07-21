<?php

namespace App\Modules\Wifi\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;
use App\Modules\Wifi\Models\WifiNetwork;

/** Rotation schedule and rotate are facility/admin. */
class WifiRotationPolicy
{
    public function view(User $user, WifiNetwork $network): bool
    {
        return Access::managesFacility($user);
    }

    public function update(User $user, WifiNetwork $network): bool
    {
        return Access::managesFacility($user);
    }

    public function rotate(User $user, WifiNetwork $network): bool
    {
        return Access::managesFacility($user);
    }
}
