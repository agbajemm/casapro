<?php

namespace App\Modules\Badge\Database\Seeders;

use App\Modules\Badge\Services\BadgeService;
use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * M3 demo data (build order Seeds). Issues active badges for every seeded active
 * occupant and one REVOKED badge from a closed occupancy. Idempotent; no-ops if
 * the harbor-point base is absent.
 */
class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();
        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);
        $service = app(BadgeService::class);

        // Active badges for every active occupancy.
        $active = UnitOccupancy::withoutEstateScope()
            ->where('estate_id', $estate->id)
            ->where('status', 'active')
            ->get();

        foreach ($active as $occupancy) {
            $service->issueForOccupancy($occupancy);
        }

        // A closed occupancy with a REVOKED badge (die-on-close demonstration).
        $unit = Unit::withoutEstateScope()->where('estate_id', $estate->id)->where('label', '7B')->first();
        $residentA = \App\Models\User::where('email', 'resident1@harborpoint.test')->first();

        if ($unit && $residentA) {
            $closed = UnitOccupancy::withoutEstateScope()->firstOrCreate(
                [
                    'estate_id' => $estate->id,
                    'unit_id' => $unit->id,
                    'user_id' => $residentA->id,
                    'role' => 'tenant',
                    'status' => 'closed',
                ],
                [
                    'starts_at' => now()->subYears(2),
                    'ends_at' => now()->subYear(),
                    'close_reason' => 'lease_ended',
                ],
            );

            $badge = $service->issueForOccupancy($closed);
            $service->revoke($badge, $closed->id);
        }

        app(TenantContext::class)->clear();
    }
}
