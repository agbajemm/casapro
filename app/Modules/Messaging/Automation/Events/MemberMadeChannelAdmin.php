<?php

namespace App\Modules\Messaging\Automation\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

class MemberMadeChannelAdmin extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'channel.member.made_admin';
    }
}
