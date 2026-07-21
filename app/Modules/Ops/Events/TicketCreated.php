<?php

namespace App\Modules\Ops\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "ticket.created" on the Automation bus (ops.md Section 4). */
class TicketCreated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'ticket.created';
    }
}
