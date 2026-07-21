<?php

namespace App\Modules\Access\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "sos.raised" (access.md 4). Fires the alert tree. */
class SosRaised extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'sos.raised';
    }
}
