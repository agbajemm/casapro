<?php

namespace App\Modules\Wifi\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "wifi.credential_rotated" (wifi.md 5). */
class WifiCredentialRotated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'wifi.credential_rotated';
    }
}
