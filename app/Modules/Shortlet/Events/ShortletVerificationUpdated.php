<?php

namespace App\Modules\Shortlet\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "shortlet.verification_updated" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class ShortletVerificationUpdated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'shortlet.verification_updated';
    }
}
