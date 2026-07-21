<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Ops\Support\OpsAccess;

/** Shift rosters (ops.md). Operations roles view; facility roles assign. */
class ShiftPolicy
{
    public function viewAny(User $user): bool
    {
        return OpsAccess::operates($user);
    }

    public function create(User $user): bool
    {
        return OpsAccess::facility($user);
    }
}
