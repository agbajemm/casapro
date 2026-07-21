<?php

namespace App\Modules\Shortlet\Policies;

use App\Models\User;
use App\Modules\Shortlet\Models\Booking;

/**
 * Stayer session policy: the caller must be the booking's stayer. The token
 * ability (stay:{occupancy_id}) is asserted separately in the controller so the
 * boundary holds at the ability layer regardless of Policy detail (SEC-P2-05).
 */
class StaySessionPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->stayer_user_id === $user->id;
    }

    public function submitIdentity(User $user, Booking $booking): bool
    {
        return $booking->stayer_user_id === $user->id;
    }

    public function acceptRules(User $user, Booking $booking): bool
    {
        return $booking->stayer_user_id === $user->id;
    }
}
