<?php

namespace App\Modules\Amenities\Contracts;

use App\Models\User;
use App\Modules\Amenities\Models\Reservation;

/**
 * Seam over the M4 checkout rail for a paid booking (amenities.md). The default
 * adapter rides the shared PaymentDriver and creates a B2 Payment plus the M8-owned
 * reservation_payments link row; B2 may confirm or replace this with a first-class
 * booking-charge method (see REQUESTS).
 */
interface BookingCheckout
{
    /**
     * Charge a reservation and return the M4-shaped checkout payload.
     *
     * @return array{payment_id:int, amount:int, authorization_url:?string, status:string}
     */
    public function charge(Reservation $reservation, int $amountKobo, User $user): array;
}
