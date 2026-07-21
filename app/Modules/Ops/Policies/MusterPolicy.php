<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Ops\Support\OpsAccess;

/** Evacuation muster (ops.md, checklist item 6). Security/management roles. */
class MusterPolicy
{
    public function start(User $user): bool
    {
        return OpsAccess::security($user);
    }

    public function view(User $user): bool
    {
        return OpsAccess::security($user);
    }

    public function checkIn(User $user): bool
    {
        return OpsAccess::security($user);
    }

    public function end(User $user): bool
    {
        return OpsAccess::security($user);
    }
}
