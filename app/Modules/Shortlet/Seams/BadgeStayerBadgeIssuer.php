<?php

namespace App\Modules\Shortlet\Seams;

use App\Modules\Badge\Models\Badge;
use App\Modules\Badge\Services\BadgeService;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Seams\Support\ResolvesSeamActor;

/**
 * Real StayerBadgeIssuer over B3 Badge (integration adapter). One badge per active
 * occupancy: the stayer's bounded shortlet_guest occupancy is the natural key. The
 * Badge Service signs the token and writes its own audit row; B5 keeps only the
 * reference and echoes the presented token/verify_url back through the check-in
 * response. The badge dies on checkout when the occupancy closes.
 */
class BadgeStayerBadgeIssuer implements StayerBadgeIssuer
{
    use ResolvesSeamActor;

    public function __construct(private BadgeService $badges) {}

    public function issue(int $estateId, int $unitId, string $name, string $unitLabel, string $estateName, string $expiresAt): array
    {
        $occupancy = $this->resolveStayOccupancy($estateId, $unitId);
        $badge = $this->badges->issueForOccupancy($occupancy);
        $presented = $this->badges->present($badge);

        return [
            'type' => 'STAYER',
            'token' => (string) ($presented['token'] ?? ''),
            'reference' => 'bdg_'.$badge->id,
            'verify_url' => (string) ($presented['verify_url'] ?? ''),
            'expires_at' => $expiresAt,
        ];
    }

    public function revoke(int $estateId, string $reference): void
    {
        $id = $this->idFromReference($reference);
        if ($id === null) {
            return;
        }

        $badge = Badge::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->find($id);

        if ($badge) {
            $this->badges->revoke($badge);
        }
    }

    /** The active shortlet_guest occupancy the booking opened for this unit. */
    private function resolveStayOccupancy(int $estateId, int $unitId): UnitOccupancy
    {
        return UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->where('unit_id', $unitId)
            ->where('role', 'shortlet_guest')
            ->where('status', 'active')
            ->latest('id')
            ->firstOrFail();
    }
}
