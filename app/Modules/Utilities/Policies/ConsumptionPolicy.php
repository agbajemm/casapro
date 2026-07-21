<?php

namespace App\Modules\Utilities\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Utilities\Models\Meter;

/** Consumption dashboards: management estate-wide; residents their own meters. */
class ConsumptionPolicy
{
    public function view(User $user, ?Meter $meter = null): bool
    {
        if (Access::manages($user)) {
            return true;
        }

        return $meter ? Access::occupiesUnit($user, $meter->unit_id) : false;
    }

    public function viewOwn(User $user): bool
    {
        return Access::roleIn($user) !== null;
    }
}
