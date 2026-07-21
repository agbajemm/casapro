<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "impersonation.started" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class ImpersonationStarted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'impersonation.started';
    }
}
