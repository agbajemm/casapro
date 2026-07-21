<?php

namespace App\Modules\Ops\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "incident.logged" on the Automation bus (ops.md Section 4). */
class IncidentLogged extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'incident.logged';
    }
}
