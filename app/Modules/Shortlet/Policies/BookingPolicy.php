<?php

namespace App\Modules\Shortlet\Policies;

use App\Models\User;
use App\Modules\Shortlet\Models\Booking;
use App\Modules\Shortlet\Support\Access;

/**
 * Bookings: manager sees estate-wide; owner sees own units; a stayer sees only
 * their own booking. Check-in/checkout require manager or owning-owner scope on
 * the unit (object-level, not merely tenant membership) per shortlet.md.
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return Access::memberOf($user);
    }

    public function view(User $user, Booking $booking): bool
    {
        return Access::manages($user)
            || Access::ownsUnit($user, $booking->unit_id)
            || $booking->stayer_user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return Access::memberOf($user);
    }

    public function checkIn(User $user, Booking $booking): bool
    {
        return Access::managesOrOwnsUnit($user, $booking->unit_id);
    }

    public function checkout(User $user, Booking $booking): bool
    {
        return Access::managesOrOwnsUnit($user, $booking->unit_id);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return Access::managesOrOwnsUnit($user, $booking->unit_id);
    }
}
