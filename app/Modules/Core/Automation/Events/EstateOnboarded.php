<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "estate.onboarded" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class EstateOnboarded extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'estate.onboarded';
    }
}
