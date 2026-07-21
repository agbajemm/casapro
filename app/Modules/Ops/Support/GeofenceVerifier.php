<?php

namespace App\Modules\Ops\Support;

use App\Modules\Ops\Models\OpsGeofence;

/**
 * Server-side geofence check for clock-in/out (ops.md, checklist item 4). The
 * client-sent lat/lng are never trusted as a verdict: the perimeter is read from
 * the estate geofence row and the distance is computed here. When no perimeter is
 * configured the point cannot be disproven, so it is treated as inside.
 */
class GeofenceVerifier
{
    /** Earth radius in metres for the haversine distance. */
    private const EARTH_RADIUS_M = 6_371_000;

    public function inside(int $estateId, ?float $lat, ?float $lng): bool
    {
        $fence = OpsGeofence::query()->where('estate_id', $estateId)->first();

        if (! $fence) {
            return true;
        }

        if ($lat === null || $lng === null) {
            return false;
        }

        return $this->distanceMeters($lat, $lng, (float) $fence->center_lat, (float) $fence->center_lng) <= $fence->radius_m;
    }

    public function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_M * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
