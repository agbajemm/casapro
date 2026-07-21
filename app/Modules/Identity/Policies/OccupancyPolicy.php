<?php

namespace App\Modules\Identity\Policies;

use App\Models\User;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Occupancy authorization (identity.md 2.2). Admin/manager manage; a resident may
 * view their own occupancy (object-level ownership, IDOR kill SECURITY.md 6.2).
 */
class OccupancyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager', 'accountant', 'facility', 'security']);
    }

    public function view(User $user, UnitOccupancy $occupancy): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager'])
            || $occupancy->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function update(User $user, UnitOccupancy $occupancy): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }

    public function close(User $user, UnitOccupancy $occupancy): bool
    {
        return $user->hasAnyRole(['estate_admin', 'estate_manager']);
    }
}
