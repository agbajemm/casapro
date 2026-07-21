<?php

namespace App\Modules\Shortlet\Policies;

use App\Models\User;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Support\Access;

/** Manager/owner review of captured stayer identity; manager is final authority. */
class StayerProfilePolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return Access::manages($user) || Access::ownsUnit($user, $booking->unit_id);
    }

    public function verify(User $user, Booking $booking): bool
    {
        return Access::manages($user);
    }
}
