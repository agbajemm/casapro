<?php

namespace App\Modules\Wifi\Services;

use App\Models\User;
use App\Modules\AI\Contracts\WifiCards;

/**
 * Real WifiCards seam over the B3 Connectivity Card (binds over B6's stub). Returns
 * only the caller's card metadata; the secret is revealed client-side via the
 * audited reveal deep link, never through the concierge (SECURITY.md 12.5).
 */
class WifiCardsAdapter implements WifiCards
{
    public function __construct(private WifiCardService $cards) {}

    public function cardForCaller(User $caller, int $estateId): array
    {
        $cards = $this->cards->cardsFor($caller);

        $card = collect($cards)->first(fn ($c) => $c['scope'] === 'unit') ?? ($cards[0] ?? null);

        if (! $card) {
            return ['ssid' => '', 'has_password' => false, 'reveal_deep_link' => '/wifi'];
        }

        return [
            'ssid' => $card['ssid'],
            'has_password' => (bool) $card['has_password'],
            'reveal_deep_link' => '/wifi',
        ];
    }
}
