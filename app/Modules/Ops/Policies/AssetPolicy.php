<?php

namespace App\Modules\Ops\Policies;

use App\Models\User;
use App\Modules\Ops\Support\OpsAccess;

/** Asset registry (ops.md). Operations roles manage; residents have no access. */
class AssetPolicy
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

    public function delete(User $user): bool
    {
        return OpsAccess::facility($user);
    }

    public function service(User $user): bool
    {
        return OpsAccess::facility($user);
    }
}
