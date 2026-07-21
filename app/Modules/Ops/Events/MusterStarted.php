<?php

namespace App\Modules\Ops\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "muster.started" on the Automation bus (ops.md Section 4). */
class MusterStarted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'muster.started';
    }
}
