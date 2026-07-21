<?php

namespace App\Modules\Wifi\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/** Reveal audit is admin/management only. */
class WifiCredentialViewPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }
}
