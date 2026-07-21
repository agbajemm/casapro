<?php

namespace App\Modules\Messaging\Automation\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

class MessageRemovedByModerator extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'message.removed_by_moderator';
    }
}
