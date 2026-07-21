<?php

namespace App\Modules\Ops\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "muster.ended" on the Automation bus (ops.md Section 4). */
class MusterEnded extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'muster.ended';
    }
}
