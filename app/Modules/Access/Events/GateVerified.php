<?php

namespace App\Modules\Access\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "gate.verified" (access.md 4). Feeds the Anomaly Sentinel. */
class GateVerified extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'gate.verified';
    }
}
