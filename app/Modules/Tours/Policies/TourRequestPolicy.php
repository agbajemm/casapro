<?php

namespace App\Modules\Tours\Policies;

use App\Models\User;
use App\Modules\Shortlet\Support\Access;

/** Public submits; managers work the inbox and schedule/decline. */
class TourRequestPolicy
{
    public function createPublic(?User $user = null): bool
    {
        return true;
    }

    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function view(User $user): bool
    {
        return Access::manages($user);
    }

    public function schedule(User $user): bool
    {
        return Access::manages($user);
    }

    public function decline(User $user): bool
    {
        return Access::manages($user);
    }
}
