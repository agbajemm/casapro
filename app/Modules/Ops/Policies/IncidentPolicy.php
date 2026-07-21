<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Ops\Support\OpsAccess;

/** Incident log (ops.md). Operations/security roles; residents denied. */
class IncidentPolicy
{
    public function viewAny(User $user): bool
    {
        return OpsAccess::operates($user);
    }

    public function view(User $user): bool
    {
        return OpsAccess::operates($user);
    }

    public function create(User $user): bool
    {
        return OpsAccess::security($user);
    }
}
