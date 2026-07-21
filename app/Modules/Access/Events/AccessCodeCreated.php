<?php

namespace App\Modules\Access\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "access_code.created" (access.md 4). */
class AccessCodeCreated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'access_code.created';
    }
}
