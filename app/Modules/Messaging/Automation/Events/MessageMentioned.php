<?php

namespace App\Modules\Messaging\Automation\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

class MessageMentioned extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'message.mentioned';
    }
}
