<?php

namespace App\Modules\Access\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/** Visitor profiles are created by any active member for their own codes. */
class VisitorPolicy
{
    public function create(User $user): bool
    {
        return Access::isMember($user);
    }
}
