<?php

namespace App\Modules\Messaging\Automation\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Fast-tier triage, batched via BatchDispatcher (messaging.md Section 4). */
class MessageReported extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'message.reported';
    }
}
