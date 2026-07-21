<?php

namespace App\Modules\Amenities\Policies;

use App\Models\User;
use App\Modules\Amenities\Models\LoadingBayReservation;
use App\Modules\Amenities\Support\AmenityAccess;
use App\Modules\Billing\Support\Access;

/**
 * Loading bay slot reservations (amenities.md). Members see the bay calendar and
 * reserve a slot; the booking owner or management cancels.
 */
class LoadingBayPolicy
{
    public function viewAny(User $user): bool
    {
        return AmenityAccess::member($user);
    }

    public function create(User $user): bool
    {
        return AmenityAccess::member($user);
    }

    public function cancel(User $user, LoadingBayReservation $reservation): bool
    {
        if (AmenityAccess::manages($user)) {
            return true;
        }

        if ((int) $reservation->user_id === (int) $user->id) {
            return true;
        }

        return Access::occupiesUnit($user, $reservation->unit_id, $reservation->estate_id);
    }
}
