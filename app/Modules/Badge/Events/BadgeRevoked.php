<?php

namespace App\Modules\Badge\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "badge.revoked" (badge.md 6). */
class BadgeRevoked extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'badge.revoked';
    }
}
