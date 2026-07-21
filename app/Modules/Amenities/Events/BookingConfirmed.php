<?php

namespace App\Modules\Amenities\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "booking.confirmed" on the Automation bus (amenities.md Section 4). */
class BookingConfirmed extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'booking.confirmed';
    }
}
