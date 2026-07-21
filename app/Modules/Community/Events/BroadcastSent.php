<?php

namespace App\Modules\Community\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/**
 * Domain event "broadcast.sent" on the Automation bus (community.md Section 4).
 * Payload: broadcast_id, recipient_count. May cross-post into the M14 General
 * channel as a pinned system message (broadcast bridge).
 */
class BroadcastSent extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'broadcast.sent';
    }
}
