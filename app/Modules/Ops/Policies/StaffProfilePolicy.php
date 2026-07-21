<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Ops\Support\OpsAccess;

/** Staff profiles (ops.md, checklist item 5). Role-gated; residents denied. */
class StaffProfilePolicy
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
        return OpsAccess::facility($user);
    }

    public function update(User $user): bool
    {
        return OpsAccess::facility($user);
    }
}
