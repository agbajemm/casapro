<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "occupancy.closing" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class OccupancyClosing extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'occupancy.closing';
    }
}
