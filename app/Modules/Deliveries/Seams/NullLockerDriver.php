<?php

namespace App\Modules\Deliveries\Seams;

/**
 * The default LockerDriver: no hardware installed. Every call returns the designed
 * disabled state ("locker_disabled") and grants no access. Selected whenever
 * casapro.features.locker.driver is "none" (the default), so the SCAFFOLD locker
 * endpoints answer HTTP 200 with the disabled shape and never fail.
 */
class NullLockerDriver implements LockerDriver
{
    private const DISABLED = ['status' => 'locker_disabled'];

    public function enabled(): bool
    {
        return false;
    }

    public function banks(int $estateId): array
    {
        return self::DISABLED;
    }

    public function assign(int $estateId, int $deliveryId): array
    {
        return self::DISABLED;
    }

    public function release(int $estateId, int $lockerId): array
    {
        return self::DISABLED;
    }
}
