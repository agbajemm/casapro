<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "occupancy.closed" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class OccupancyClosed extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'occupancy.closed';
    }
}
