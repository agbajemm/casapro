<?php

namespace App\Modules\Shortlet\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "shortlet.booking_created" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class ShortletBookingCreated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'shortlet.booking_created';
    }
}
