<?php

namespace App\Modules\Shortlet\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "shortlet.levy_billed" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class ShortletLevyBilled extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'shortlet.levy_billed';
    }
}
