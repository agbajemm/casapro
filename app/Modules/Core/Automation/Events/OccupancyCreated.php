<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "occupancy.created" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class OccupancyCreated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'occupancy.created';
    }
}
