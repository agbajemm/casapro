<?php

namespace App\Modules\Amenities\Policies;

use App\Models\User;
use App\Modules\Amenities\Models\Reservation;
use App\Modules\Amenities\Support\AmenityAccess;
use App\Modules\Billing\Support\Access;

/**
 * Reservations (amenities.md, checklist item 1). The console list is management-only;
 * residents create and read only their own reservations (object-level ownership). A
 * resident reading or cancelling another resident's reservation is denied (IDOR 403).
 * The QR check-in is run by an operations role at the door, or by the booking owner.
 */
class ReservationPolicy
{
    /** Console list of every reservation in the estate. */
    public function viewAny(User $user): bool
    {
        return AmenityAccess::manages($user);
    }

    /** The caller's own reservations list. */
    public function viewOwn(User $user): bool
    {
        return AmenityAccess::member($user);
    }

    public function create(User $user): bool
    {
        return AmenityAccess::member($user);
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return AmenityAccess::manages($user) || $this->owns($user, $reservation);
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return AmenityAccess::manages($user) || $this->owns($user, $reservation);
    }

    public function reschedule(User $user, Reservation $reservation): bool
    {
        return AmenityAccess::manages($user) || $this->owns($user, $reservation);
    }

    public function checkIn(User $user, Reservation $reservation): bool
    {
        return AmenityAccess::operates($user) || $this->owns($user, $reservation);
    }

    private function owns(User $user, Reservation $reservation): bool
    {
        if ((int) $reservation->user_id === (int) $user->id) {
            return true;
        }

        return Access::occupiesUnit($user, $reservation->unit_id, $reservation->estate_id);
    }
}
