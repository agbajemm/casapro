<?php

namespace App\Modules\Shortlet\Seams;

/**
 * Narrow seam over B3 Badge (STAYER badge variant). B3 rebinds the real
 * implementation at integration; the Fake serves dev and tests. The Badge
 * Service signs the token and writes its own audit row.
 */
interface StayerBadgeIssuer
{
    /**
     * Issue a STAYER badge for the booking window.
     *
     * @return array{type:string, token:string, reference:string, verify_url:string, expires_at:string}
     */
    public function issue(int $estateId, int $unitId, string $name, string $unitLabel, string $estateName, string $expiresAt): array;

    /** Revoke the badge (checkout sweep / occupancy close). */
    public function revoke(int $estateId, string $reference): void;
}
