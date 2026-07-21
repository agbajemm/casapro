<?php

namespace App\Modules\Utilities\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterSnap;

/** Meter Snap: management or the unit occupant. */
class MeterSnapPolicy
{
    public function create(User $user, Meter $meter): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $meter->unit_id);
    }

    public function view(User $user, MeterSnap $snap): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $snap->meter?->unit_id);
    }
}
