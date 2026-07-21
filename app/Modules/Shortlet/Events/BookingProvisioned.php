<?php

namespace App\Modules\Shortlet\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "booking.provisioned" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class BookingProvisioned extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'booking.provisioned';
    }
}
