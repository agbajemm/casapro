<?php

namespace App\Modules\Deliveries\Seams\Fakes;

use App\Modules\Deliveries\Seams\BadgeHandoverVerifier;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Test/dev BadgeHandoverVerifier that exercises the real occupancy binding without a
 * live B3 badge. A well-formed token ("bdg_..." not containing "bad"/"revoked")
 * stands in for a HMAC-valid ACTIVE badge; the occupancy-of-unit check is real, so
 * the non-occupant and wrong-unit denials (the load-bearing custody controls) run
 * exactly as in production. Badge HMAC forgery itself is covered by B3's own suite
 * and the real adapter.
 */
class FakeBadgeHandoverVerifier implements BadgeHandoverVerifier
{
    public function verify(int $estateId, string $badgeToken, int $receivingOccupancyId, int $unitId): array
    {
        $wellFormed = str_starts_with($badgeToken, 'bdg_')
            && ! str_contains($badgeToken, 'bad')
            && ! str_contains($badgeToken, 'revoked');

        if (! $wellFormed) {
            return ['ok' => false, 'reason' => 'invalid_badge', 'name' => null, 'user_id' => null];
        }

        $occupancy = UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('id', $receivingOccupancyId)
            ->where('unit_id', $unitId)
            ->where('status', 'active')
            ->first();

        if (! $occupancy instanceof UnitOccupancy) {
            return ['ok' => false, 'reason' => 'not_unit_occupant', 'name' => null, 'user_id' => null];
        }

        return [
            'ok' => true,
            'reason' => null,
            'name' => $occupancy->user?->name ?? $occupancy->member_name,
            'user_id' => $occupancy->user_id,
        ];
    }
}
