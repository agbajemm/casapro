<?php

namespace App\Modules\Wifi\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;
use App\Modules\Wifi\Models\WifiNetwork;

/** Networks: members read in-scope; facility/admin manage. */
class WifiNetworkPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::isMember($user);
    }

    public function view(User $user, WifiNetwork $network): bool
    {
        if (Access::managesFacility($user)) {
            return true;
        }

        // Unit-scope networks are visible only to that unit's active occupants.
        if ($network->scope === 'unit') {
            return Access::occupiesUnit($user, $network->scope_id, $network->estate_id);
        }

        return Access::isMember($user, $network->estate_id);
    }

    public function create(User $user): bool
    {
        return Access::managesFacility($user);
    }

    public function update(User $user, WifiNetwork $network): bool
    {
        return Access::managesFacility($user);
    }

    public function delete(User $user, WifiNetwork $network): bool
    {
        return Access::manages($user);
    }
}
