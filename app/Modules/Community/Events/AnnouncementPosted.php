<?php

namespace App\Modules\Community\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "announcement.posted" on the Automation bus (community.md Section 4). */
class AnnouncementPosted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'announcement.posted';
    }
}
