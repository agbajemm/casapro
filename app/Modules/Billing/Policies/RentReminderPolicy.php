<?php

namespace App\Modules\Billing\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Identity\Models\UnitOccupancy;

/** Rent reminder record on an occupancy: management, or the occupant themselves. */
class RentReminderPolicy
{
    public function view(User $user, UnitOccupancy $occupancy): bool
    {
        return Access::manages($user) || $occupancy->user_id === $user->id;
    }

    public function update(User $user, UnitOccupancy $occupancy): bool
    {
        return Access::manages($user);
    }
}
