<?php

namespace App\Modules\Badge\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "badge.issued" (badge.md 6). */
class BadgeIssued extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'badge.issued';
    }
}
