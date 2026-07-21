<?php

namespace App\Modules\Tours\Policies;

use App\Models\User;
use App\Modules\Shortlet\Support\Access;

/** Public reads are open; page config is management-only. */
class TourPagePolicy
{
    public function viewPublic(?User $user = null): bool
    {
        return true;
    }

    public function view(User $user): bool
    {
        return Access::manages($user);
    }

    public function update(User $user): bool
    {
        return Access::manages($user);
    }
}
