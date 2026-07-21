<?php

namespace App\Modules\Badge\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "badge.rotated" (badge.md 6). */
class BadgeRotated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'badge.rotated';
    }
}
