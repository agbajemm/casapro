<?php

namespace App\Modules\Utilities\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Utilities\Models\Meter;

/** Vends: the unit occupant or management; own history for residents. */
class VendPolicy
{
    public function viewOwn(User $user): bool
    {
        return Access::roleIn($user) !== null;
    }

    public function create(User $user, Meter $meter): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $meter->unit_id);
    }

    public function viewAny(User $user, Meter $meter): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $meter->unit_id);
    }
}
