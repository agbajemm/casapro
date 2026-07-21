<?php

namespace App\Modules\Utilities\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "meter_snap.reviewed" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 * Fired by B2 through the AutomationDispatcher.
 */
class MeterSnapReviewed extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'meter_snap.reviewed';
    }
}
