<?php

namespace App\Modules\Shortlet\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "shortlet.identity_submitted" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class ShortletIdentitySubmitted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'shortlet.identity_submitted';
    }
}
