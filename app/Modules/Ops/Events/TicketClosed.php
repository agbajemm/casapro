<?php

namespace App\Modules\Ops\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "ticket.closed" (rating drives CSAT rollups) (ops.md Section 4). */
class TicketClosed extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'ticket.closed';
    }
}
