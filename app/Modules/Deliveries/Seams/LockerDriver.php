<?php

namespace App\Modules\Deliveries\Seams;

/**
 * Smart-locker hardware seam (deliveries.md 2.4 SCAFFOLD, ADDENDUM_C C1/C5). Estates
 * that install locker hardware later plug in a real driver behind
 * casapro.features.locker.driver without a rebuild. Until then the default is the
 * NullLockerDriver, and every locker endpoint returns the designed
 * data.status: "locker_disabled" (HTTP 200). A live badge-gated locker release
 * inherits the M3 badge control (SECURITY.md 17.10).
 */
interface LockerDriver
{
    public function enabled(): bool;

    /**
     * Bank/bay availability.
     *
     * @return array<string,mixed>
     */
    public function banks(int $estateId): array;

    /**
     * Assign a parcel to a locker bay. IDEMPOTENT at the caller.
     *
     * @return array<string,mixed>
     */
    public function assign(int $estateId, int $deliveryId): array;

    /**
     * Badge-gated locker open/release.
     *
     * @return array<string,mixed>
     */
    public function release(int $estateId, int $lockerId): array;
}
