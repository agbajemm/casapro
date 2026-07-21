<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "booking.confirmed" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class BookingConfirmed extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'booking.confirmed';
    }
}
