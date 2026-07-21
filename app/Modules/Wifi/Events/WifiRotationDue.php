<?php

namespace App\Modules\Wifi\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "wifi.rotation_due" (wifi.md 5). Drives the facility task. */
class WifiRotationDue extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'wifi.rotation_due';
    }
}
