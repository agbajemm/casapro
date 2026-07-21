<?php

use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;

function memHeaders($user, $estate): array
{
    return array_merge(bearer($user), ['X-Estate-Id' => (string) $estate->id]);
}

it('lets the primary resident register a household member', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');
    bindTenant($estate);
    $unit = Unit::create(['label' => 'B-1204']);
    $occupancy = UnitOccupancy::create(['unit_id' => $unit->id, 'user_id' => $resident->id, 'role' => 'owner', 'starts_at' => now(), 'status' => 'active']);

    $this->withHeaders(memHeaders($resident, $estate))->postJson("/api/v1/occupancies/{$occupancy->id}/members", [
        'role' => 'domestic_staff', 'name' => 'Grace Udo', 'phone' => '+2348090000000', 'relationship' => 'housekeeper',
    ])->assertCreated()->assertJsonPath('data.parent_occupancy_id', $occupancy->id);
});

it('abuse: a resident cannot register members under another resident occupancy (IDOR)', function () {
    $estate = makeEstate();
    $owner = memberOf($estate, 'resident');
    $attacker = memberOf($estate, 'resident');
    bindTenant($estate);
    $unit = Unit::create(['label' => 'B-1204']);
    $occupancy = UnitOccupancy::create(['unit_id' => $unit->id, 'user_id' => $owner->id, 'role' => 'owner', 'starts_at' => now(), 'status' => 'active']);

    $this->withHeaders(memHeaders($attacker, $estate))->postJson("/api/v1/occupancies/{$occupancy->id}/members", [
        'role' => 'household_member', 'name' => 'Intruder',
    ])->assertStatus(403);
});
