<?php

namespace App\Modules\AI\Contracts;

use App\Models\User;

/** Seam over B/WiFi. Returns the caller's WiFi card; secret revealed client-side only. */
interface WifiCards
{
    /**
     * @return array{ssid:string, has_password:bool, reveal_deep_link:string}
     */
    public function cardForCaller(User $caller, int $estateId): array;
}
