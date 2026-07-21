<?php

use App\Modules\Identity\Models\Unit;

it('abuse: a user of estate B cannot read estate A units and sees zero leakage', function () {
    $estateA = makeEstate('estate-a');
    bindTenant($estateA);
    $unitA = Unit::create(['label' => 'A-1']);

    $estateB = makeEstate('estate-b');
    $userB = memberOf($estateB, 'estate_manager');

    // Direct object access under B context: the A unit is invisible (404).
    $this->withHeaders(array_merge(bearer($userB), ['X-Estate-Id' => (string) $estateB->id]))
        ->getJson("/api/v1/units/{$unitA->id}")
        ->assertStatus(404);

    // List under B context leaks nothing from A.
    $this->withHeaders(array_merge(bearer($userB), ['X-Estate-Id' => (string) $estateB->id]))
        ->getJson('/api/v1/units')
        ->assertOk()->assertJsonCount(0, 'data');
});

it('abuse: sending an estate id the user does not belong to is 403', function () {
    $estateA = makeEstate('estate-a');
    $estateB = makeEstate('estate-b');
    $userB = memberOf($estateB, 'estate_manager');

    $this->withHeaders(array_merge(bearer($userB), ['X-Estate-Id' => (string) $estateA->id]))
        ->getJson('/api/v1/units')
        ->assertStatus(403);
});
