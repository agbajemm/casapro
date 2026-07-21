<?php

namespace App\Modules\Utilities\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Utilities\Models\Meter;

/** Meters: management estate-wide; residents object-level on their own units. */
class MeterPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function viewOwn(User $user): bool
    {
        return Access::roleIn($user) !== null;
    }

    public function create(User $user): bool
    {
        return Access::manages($user);
    }

    public function update(User $user, ?Meter $meter = null): bool
    {
        return Access::manages($user);
    }

    public function view(User $user, Meter $meter): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $meter->unit_id);
    }
}
