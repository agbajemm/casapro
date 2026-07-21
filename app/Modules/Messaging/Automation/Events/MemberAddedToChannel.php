<?php

namespace App\Modules\Messaging\Automation\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

class MemberAddedToChannel extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'channel.member.added';
    }
}
