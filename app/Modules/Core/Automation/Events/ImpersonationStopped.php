<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "impersonation.stopped" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class ImpersonationStopped extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'impersonation.stopped';
    }
}
