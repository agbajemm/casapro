<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "move_flow.started" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class MoveFlowStarted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'move_flow.started';
    }
}
