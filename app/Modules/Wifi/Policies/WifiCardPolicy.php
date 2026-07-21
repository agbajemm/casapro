<?php

namespace App\Modules\Wifi\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;
use App\Modules\Wifi\Models\WifiNetwork;

/** The Connectivity Card is any authenticated user's own scopes (NO-TENANT). */
class WifiCardPolicy
{
    public function viewOwn(User $user): bool
    {
        return true; // scoping happens in the service against active occupancies
    }

    public function shareGuest(User $user, WifiNetwork $network): bool
    {
        // Only guest-shareable networks, and the caller must be an active member.
        return $network->isShareable() && Access::isMember($user, $network->estate_id);
    }
}
