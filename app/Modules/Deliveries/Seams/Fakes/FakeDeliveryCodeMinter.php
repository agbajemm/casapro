<?php

namespace App\Modules\Deliveries\Seams\Fakes;

use App\Modules\Deliveries\Seams\DeliveryCodeMinter;
use Illuminate\Support\Str;

/**
 * Deterministic DeliveryCodeMinter for dev and tests with no B3 dependency. Returns
 * a plausible 6-digit + QR shape without touching access_codes.
 */
class FakeDeliveryCodeMinter implements DeliveryCodeMinter
{
    public function mintDeliveryCode(int $estateId, int $unitId, string $windowStart, string $windowEnd, ?int $maxUses = 1): array
    {
        return [
            'id' => random_int(1, 99999),
            'code' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
            'qr_token' => 'gate_'.Str::random(24),
            'purpose' => 'delivery',
            'type' => $maxUses === 1 ? 'single' : 'multi',
            'max_uses' => $maxUses,
            'starts_at' => $windowStart,
            'ends_at' => $windowEnd,
        ];
    }
}
