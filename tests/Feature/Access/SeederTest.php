<?php

use App\Modules\Access\Database\Seeders\AccessSeeder;
use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Models\NetworkFlag;
use App\Modules\Access\Models\Vehicle;
use App\Modules\Badge\Database\Seeders\BadgeSeeder;
use App\Modules\Badge\Models\Badge;
use App\Modules\Core\Models\Estate;
use App\Modules\Wifi\Database\Seeders\WifiSeeder;
use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiNetwork;

/*
 * B3 module seeders (build order Seeds, checklist DoD). Idempotent and additive on
 * the harbor-point base. Also covers the Badge and WiFi seeders (run under the
 * Access filter alongside the base seed).
 */

it('seeds Access, Badge, and WiFi demo data idempotently on harbor-point', function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    // Run twice to prove idempotency.
    foreach ([1, 2] as $pass) {
        app(AccessSeeder::class)->run();
        app(BadgeSeeder::class)->run();
        app(WifiSeeder::class)->run();
    }

    $estate = Estate::where('slug', 'harbor-point')->first();

    // Access: codes of each type plus an expired one, a vehicle, a shared flag.
    $codes = AccessCode::withoutEstateScope()->where('estate_id', $estate->id);
    expect((clone $codes)->where('type', 'single')->exists())->toBeTrue()
        ->and((clone $codes)->where('type', 'multi')->exists())->toBeTrue()
        ->and((clone $codes)->where('type', 'recurring')->exists())->toBeTrue();
    expect(Vehicle::withoutEstateScope()->where('estate_id', $estate->id)->exists())->toBeTrue()
        ->and(NetworkFlag::where('shared_by_estate_id', $estate->id)->exists())->toBeTrue();

    // Badge: active badges for occupants plus one revoked from a closed occupancy.
    expect(Badge::withoutEstateScope()->where('estate_id', $estate->id)->where('status', 'ACTIVE')->exists())->toBeTrue()
        ->and(Badge::withoutEstateScope()->where('estate_id', $estate->id)->where('status', 'REVOKED')->exists())->toBeTrue();

    // WiFi: estate + unit networks with encrypted credentials and a rotation due.
    expect(WifiNetwork::withoutEstateScope()->where('estate_id', $estate->id)->where('scope', 'unit')->exists())->toBeTrue()
        ->and(WifiCredential::withoutEstateScope()->where('estate_id', $estate->id)->exists())->toBeTrue();

    // No duplication across the two passes (idempotent).
    expect(WifiNetwork::withoutEstateScope()->where('estate_id', $estate->id)->where('ssid', 'HarborB-12A')->count())->toBe(1);
});
