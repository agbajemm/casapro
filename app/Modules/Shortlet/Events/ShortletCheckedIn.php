<?php

namespace App\Modules\Shortlet\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "shortlet.checked_in" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class ShortletCheckedIn extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'shortlet.checked_in';
    }
}
