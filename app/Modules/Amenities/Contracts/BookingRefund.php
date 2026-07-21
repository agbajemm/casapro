<?php

namespace App\Modules\Amenities\Contracts;

use App\Models\User;
use App\Modules\Amenities\Models\Reservation;

/**
 * Seam over the audited M4 refund rail (amenities.md). The default adapter records a
 * queued refund intent on reservation_payments and, behind a feature flag, calls the
 * shared PaymentDriver transfer. B2 owns the audited refund rail and may replace this
 * binding (see REQUESTS).
 */
interface BookingRefund
{
    /**
     * Queue or issue a refund for a cancelled reservation.
     *
     * @return array{amount:int, status:string}
     */
    public function refund(Reservation $reservation, int $amountKobo, User $user): array;
}
