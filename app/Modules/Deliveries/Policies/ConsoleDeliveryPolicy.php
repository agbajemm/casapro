<?php

namespace App\Modules\Deliveries\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/**
 * Manager delivery console (deliveries.md 2.3). Estate admin/manager only.
 */
class ConsoleDeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::manages($user);
    }

    public function analytics(User $user): bool
    {
        return Access::manages($user);
    }
}
