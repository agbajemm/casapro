<?php

use App\Modules\Identity\Models\Unit;

function tenantHeaders($user, $estate): array
{
    return array_merge(bearer($user), ['X-Estate-Id' => (string) $estate->id]);
}

it('creates a building and a unit as a manager', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    $headers = tenantHeaders($manager, $estate);

    $building = $this->withHeaders($headers)->postJson('/api/v1/buildings', ['name' => 'Tower A', 'label' => 'A'])
        ->assertCreated()->json('data.id');

    $this->withHeaders($headers)->postJson('/api/v1/units', [
        'building_id' => $building, 'block' => 'B', 'floor' => '12', 'label' => 'B-1204', 'type' => '3_bed', 'sqm' => 142,
    ])->assertCreated()->assertJsonPath('data.status', 'vacant')->assertJsonPath('data.block', 'B');
});

it('abuse: a resident cannot create a unit', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');

    $this->withHeaders(tenantHeaders($resident, $estate))
        ->postJson('/api/v1/units', ['label' => 'X1'])
        ->assertStatus(403);
});

it('lists units scoped to the estate', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);
    Unit::create(['label' => 'U1']);
    Unit::create(['label' => 'U2']);

    $this->withHeaders(tenantHeaders($manager, $estate))->getJson('/api/v1/units')
        ->assertOk()->assertJsonCount(2, 'data');
});
