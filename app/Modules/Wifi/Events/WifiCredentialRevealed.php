<?php

namespace App\Modules\Wifi\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "wifi.credential_revealed" (wifi.md 5). Reveal-burst anchor. */
class WifiCredentialRevealed extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'wifi.credential_revealed';
    }
}
