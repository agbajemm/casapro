<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "move_flow.completed" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class MoveFlowCompleted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'move_flow.completed';
    }
}
