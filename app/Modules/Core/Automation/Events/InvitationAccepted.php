<?php

namespace App\Modules\Core\Automation\Events;

/**
 * Domain event "invitation.accepted" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md).
 */
class InvitationAccepted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'invitation.accepted';
    }
}
