<?php

namespace App\Modules\Utilities\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Utilities\Models\Meter;

/** Readings: management or the unit occupant (resident readings flagged for review). */
class MeterReadingPolicy
{
    public function viewAny(User $user, Meter $meter): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $meter->unit_id);
    }

    public function create(User $user, Meter $meter): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $meter->unit_id);
    }

    public function import(User $user): bool
    {
        return Access::manages($user);
    }
}
