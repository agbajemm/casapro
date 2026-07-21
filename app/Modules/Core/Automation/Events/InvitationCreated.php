<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "invitation.created" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class InvitationCreated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'invitation.created';
    }
}
