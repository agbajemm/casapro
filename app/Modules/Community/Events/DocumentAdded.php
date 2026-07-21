<?php

namespace App\Modules\Community\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "document.added" on the Automation bus (community.md Section 4). */
class DocumentAdded extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'document.added';
    }
}
