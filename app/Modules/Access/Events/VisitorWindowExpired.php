<?php

namespace App\Modules\Access\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "visitor.window_expired" (access.md 4). Auto-voids the code. */
class VisitorWindowExpired extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'visitor.window_expired';
    }
}
