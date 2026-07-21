<?php

namespace App\Modules\Tours\Policies;

use App\Models\User;
use App\Modules\Shortlet\Support\Access;

/** Slots are management-defined. */
class TourSlotPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function update(User $user): bool
    {
        return Access::manages($user);
    }
}
