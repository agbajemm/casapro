<?php

namespace App\Modules\Deposits\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "inspection.completed" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class InspectionCompleted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'inspection.completed';
    }
}
