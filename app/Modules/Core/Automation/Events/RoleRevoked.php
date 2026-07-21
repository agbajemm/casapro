<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "role.revoked" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class RoleRevoked extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'role.revoked';
    }
}
