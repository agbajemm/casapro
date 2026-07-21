<?php

namespace App\Modules\Shortlet\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "shortlet.checkout" on the Automation bus (PLAYBOOK 7A, CONVENTIONS.md). */
class ShortletCheckout extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'shortlet.checkout';
    }
}
