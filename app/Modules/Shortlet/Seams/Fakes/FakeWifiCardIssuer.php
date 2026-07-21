<?php

namespace App\Modules\Shortlet\Seams\Fakes;

use App\Modules\Shortlet\Seams\WifiCardIssuer;
use Illuminate\Support\Str;

/** Deterministic-shape fake of the B3 WiFi seam (dev + tests). */
class FakeWifiCardIssuer implements WifiCardIssuer
{
    public function issueCard(int $estateId, int $unitId, string $expiresAt): array
    {
        $ssid = 'Estate-Guest';

        return [
            'ssid' => $ssid,
            'reveal_token' => 'w_'.Str::random(20),
            'reference' => 'wifi_'.Str::random(12),
            // The QR carries an empty P: until the stayer reveals (SECURITY.md 5).
            'wifi_qr' => 'WIFI:T:WPA;S:'.$ssid.';P:REVEAL;;',
            'expires_at' => $expiresAt,
        ];
    }

    public function expire(int $estateId, string $reference): void
    {
        // No-op fake: the real B3 WiFi Service expires the card.
    }
}
