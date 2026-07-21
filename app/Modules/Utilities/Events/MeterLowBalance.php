<?php

namespace App\Modules\Utilities\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "meter.low_balance" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 * Fired by B2 through the AutomationDispatcher.
 */
class MeterLowBalance extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'meter.low_balance';
    }
}
