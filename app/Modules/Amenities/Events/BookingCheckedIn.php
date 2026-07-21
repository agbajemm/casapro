<?php

namespace App\Modules\Amenities\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "booking.checked_in" on the Automation bus (amenities.md Section 4). */
class BookingCheckedIn extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'booking.checked_in';
    }
}
