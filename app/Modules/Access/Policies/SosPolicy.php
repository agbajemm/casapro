<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/** Any active member (resident, staff, or security) may raise an SOS. */
class SosPolicy
{
    public function raise(User $user): bool
    {
        return Access::isMember($user);
    }
}
