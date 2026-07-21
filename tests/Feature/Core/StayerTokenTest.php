<?php

use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;

it('abuse: a restricted stayer token is rejected on full-resident surfaces', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $unit = Unit::create(['label' => 'B-7']);
    $stayer = memberOf($estate, 'stayer');
    $occupancy = UnitOccupancy::create([
        'unit_id' => $unit->id, 'user_id' => $stayer->id, 'role' => 'shortlet_guest',
        'starts_at' => now(), 'status' => 'active',
    ]);

    // Mint the restricted stayer ability set (CONVENTIONS.md auth).
    $token = $stayer->createToken('stayer', ['stay:'.$occupancy->id, 'me:badge', 'me:wifi'])->plainTextToken;
    $headers = ['Authorization' => 'Bearer '.$token];

    // /me is unrestricted, so it works.
    $this->withHeaders($headers)->getJson('/api/v1/me')->assertOk();

    // But full-resident surfaces reject the stayer token at the ability layer (403).
    $this->withHeaders($headers)->getJson('/api/v1/me/notifications')->assertStatus(403);
    $this->withHeaders(array_merge($headers, ['X-Estate-Id' => (string) $estate->id]))
        ->getJson('/api/v1/units')->assertStatus(403);
});

it('a full login token reaches resident surfaces', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');

    $this->withHeaders(bearer($resident))->getJson('/api/v1/me/notifications')->assertOk();
});
