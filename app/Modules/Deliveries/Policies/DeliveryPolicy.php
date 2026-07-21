<?php

namespace App\Modules\Deliveries\Policies;

use App\Models\User;
use App\Modules\Access\Support\Access;
use App\Modules\Deliveries\Models\Delivery;

/**
 * Object-level ownership on resident delivery actions (deliveries.md 2.1, SECURITY.md
 * 17.8). A resident reads, holds, and releases only their own unit's deliveries;
 * management sees estate-wide.
 */
class DeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::isMember($user);
    }

    public function view(User $user, Delivery $delivery): bool
    {
        return $this->owns($user, $delivery) || Access::manages($user);
    }

    public function create(User $user): bool
    {
        return Access::isMember($user);
    }

    public function hold(User $user, Delivery $delivery): bool
    {
        return $this->owns($user, $delivery);
    }

    public function release(User $user, Delivery $delivery): bool
    {
        return $this->owns($user, $delivery);
    }

    private function owns(User $user, Delivery $delivery): bool
    {
        return $delivery->expected_by_user_id === $user->id
            || Access::occupiesUnit($user, $delivery->unit_id, $delivery->estate_id);
    }
}
