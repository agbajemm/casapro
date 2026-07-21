<?php

namespace App\Modules\Wifi\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;
use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiNetwork;

/**
 * Credentials: facility/admin manage; reveal is allowed for the caller's own unit
 * scope (no step-up) and for any broader scope with step-up (enforced in the
 * controller, checklist 9). Object-level ownership: residents reveal only in-scope.
 */
class WifiCredentialPolicy
{
    public function viewAny(User $user, WifiNetwork $network): bool
    {
        return Access::managesFacility($user);
    }

    public function create(User $user, WifiNetwork $network): bool
    {
        return Access::managesFacility($user);
    }

    public function update(User $user, WifiCredential $credential): bool
    {
        return Access::managesFacility($user);
    }

    /** May the caller reveal this credential at all (scope visibility gate)? */
    public function reveal(User $user, WifiCredential $credential): bool
    {
        if (Access::managesFacility($user)) {
            return true;
        }

        $network = $credential->network;
        if (! $network) {
            return false;
        }

        // Unit-scope: only that unit's active occupants.
        if ($network->scope === 'unit') {
            return Access::occupiesUnit($user, $network->scope_id, $credential->estate_id);
        }

        // Estate/building/amenity: any active member of the estate.
        return Access::isMember($user, $credential->estate_id);
    }

    /** Own-unit reveals do not require step-up; broader scopes do (checklist 9). */
    public function isOwnUnit(User $user, WifiCredential $credential): bool
    {
        $network = $credential->network;

        return $network
            && $network->scope === 'unit'
            && Access::occupiesUnit($user, $network->scope_id, $credential->estate_id);
    }
}
