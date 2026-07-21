<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "estate.plan_changed" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class EstatePlanChanged extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'estate.plan_changed';
    }
}
