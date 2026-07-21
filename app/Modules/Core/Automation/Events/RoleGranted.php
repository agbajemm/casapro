<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "role.granted" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class RoleGranted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'role.granted';
    }
}
