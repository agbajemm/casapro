<?php

namespace App\Modules\Payments\Policies;

use App\Models\User;
use App\Modules\Billing\Support\Access;
use App\Modules\Identity\Models\Unit;

/** DVA provision is management; read by management or the unit occupant. */
class VirtualAccountPolicy
{
    public function provision(User $user, ?Unit $unit = null): bool
    {
        return Access::manages($user);
    }

    public function view(User $user, ?Unit $unit = null): bool
    {
        return Access::manages($user) || Access::occupiesUnit($user, $unit?->id);
    }
}
