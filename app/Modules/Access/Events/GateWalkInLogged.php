<?php

namespace App\Modules\Access\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "gate.walk_in_logged" (access.md 4). */
class GateWalkInLogged extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'gate.walk_in_logged';
    }
}
