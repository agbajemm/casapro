<?php

namespace App\Modules\Amenities\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "lift_booking.confirmed" on the Automation bus (amenities.md 4). */
class LiftBookingConfirmed extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'lift_booking.confirmed';
    }
}
