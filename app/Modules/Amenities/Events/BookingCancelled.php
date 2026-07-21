<?php

namespace App\Modules\Amenities\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "booking.cancelled" on the Automation bus (amenities.md Section 4). */
class BookingCancelled extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'booking.cancelled';
    }
}
