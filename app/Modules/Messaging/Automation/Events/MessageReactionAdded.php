<?php

namespace App\Modules\Messaging\Automation\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

class MessageReactionAdded extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'message.reaction.added';
    }
}
