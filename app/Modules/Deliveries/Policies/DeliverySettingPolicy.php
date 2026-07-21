<?php

namespace App\Modules\Deliveries\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;

/**
 * Estate delivery settings (deliveries.md 2.3, 3.7). Estate admin/manager only.
 */
class DeliverySettingPolicy
{
    public function view(User $user): bool
    {
        return Access::manages($user);
    }

    public function update(User $user): bool
    {
        return Access::manages($user);
    }
}
