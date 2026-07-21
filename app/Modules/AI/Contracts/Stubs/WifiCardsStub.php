<?php

namespace App\Modules\AI\Contracts\Stubs;

use App\Models\User;
use App\Modules\AI\Contracts\WifiCards;

/** Stub until WiFi cards land (filed in REQUESTS.md). Never returns the password. */
class WifiCardsStub implements WifiCards
{
    public function cardForCaller(User $caller, int $estateId): array
    {
        return ['ssid' => 'CasaPro-Guest', 'has_password' => true, 'reveal_deep_link' => '/wifi'];
    }
}
