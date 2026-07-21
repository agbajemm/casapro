<?php

namespace App\Modules\Community\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "poll.certified" on the Automation bus (community.md Section 4). */
class PollCertified extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'poll.certified';
    }
}
