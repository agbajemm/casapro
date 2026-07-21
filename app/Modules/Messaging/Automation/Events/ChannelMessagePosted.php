<?php

namespace App\Modules\Messaging\Automation\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Drives mention/reply/new-message notifications (messaging.md Section 4). */
class ChannelMessagePosted extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'channel.message.posted';
    }
}
