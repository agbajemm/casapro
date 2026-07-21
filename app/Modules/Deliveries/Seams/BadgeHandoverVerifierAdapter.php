<?php

namespace App\Modules\Deliveries\Seams;

use App\Modules\Badge\Models\Badge;
use App\Modules\Badge\Services\BadgeService;
use App\Modules\Badge\Services\BadgeTokenService;
use App\Modules\Identity\Models\UnitOccupancy;

/**
 * Real BadgeHandoverVerifier over B3 Badge (integration adapter in B10's namespace).
 * Delegates the HMAC + ACTIVE check to the B3 BadgeService, then binds the identity
 * to the delivery: the badge must belong to the supplied receiving occupancy, and
 * that occupancy must be an active registered occupant of the delivery's unit. This
 * is the load-bearing custody control: a non-occupant, a wrong-unit occupant, or an
 * inactive/revoked badge all fail here (SECURITY.md 17.3, checklist 5-7).
 */
class BadgeHandoverVerifierAdapter implements BadgeHandoverVerifier
{
    public function __construct(private BadgeService $badges) {}

    public function verify(int $estateId, string $badgeToken, int $receivingOccupancyId, int $unitId): array
    {
        // Locate the ACTIVE badge for the claimed occupancy in this estate.
        $badge = Badge::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('occupancy_id', $receivingOccupancyId)
            ->first();

        if (! $badge instanceof Badge || ! $badge->isActive()) {
            return ['ok' => false, 'reason' => 'invalid_badge', 'name' => null, 'user_id' => null];
        }

        // The presented token must HMAC-verify against THIS badge (current or overlap
        // grace). Recompute and constant-time compare via the token service.
        $tokens = app(BadgeTokenService::class);
        $hash = $tokens->hash($badgeToken);
        $current = $tokens->tokenFor($badge);
        $currentMatches = $current !== null && hash_equals($tokens->hash($current), $hash);
        $prevMatches = $badge->prev_token_hash !== null && hash_equals($badge->prev_token_hash, $hash);
        if (! $currentMatches && ! $prevMatches) {
            return ['ok' => false, 'reason' => 'invalid_badge', 'name' => null, 'user_id' => null];
        }

        // The occupancy must be an active registered occupant of the delivery's unit.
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
