<?php

namespace App\Modules\Amenities\Policies;

use App\Models\User;
use App\Modules\Amenities\Models\LiftBooking;
use App\Modules\Amenities\Support\AmenityAccess;
use App\Modules\Billing\Support\Access;

/**
 * Service-lift bookings (amenities.md). Members see the shared lift calendar and book
 * a move window; the booking owner or management cancels.
 */
class LiftBookingPolicy
{
    public function viewAny(User $user): bool
    {
        return AmenityAccess::member($user);
    }

    public function create(User $user): bool
    {
        return AmenityAccess::member($user);
    }

    public function cancel(User $user, LiftBooking $booking): bool
    {
        if (AmenityAccess::manages($user)) {
            return true;
        }

        if ((int) $booking->user_id === (int) $user->id) {
            return true;
        }

        return Access::occupiesUnit($user, $booking->unit_id, $booking->estate_id);
    }
}
