<?php

namespace App\Modules\Utilities\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "vend.completed" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 * Fired by B2 through the AutomationDispatcher.
 */
class VendCompleted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'vend.completed';
    }
}
