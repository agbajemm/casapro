<?php

namespace App\Modules\Wifi\Events;

use App\Modules\Core\Automation\Events\AutomationEvent;

/** Domain event "wifi.network_created" (wifi.md 5). */
class WifiNetworkCreated extends AutomationEvent
{
    public static function trigger(): string
    {
        return 'wifi.network_created';
    }
}
