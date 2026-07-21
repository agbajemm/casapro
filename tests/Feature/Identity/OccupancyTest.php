<?php

use App\Modules\Core\Models\AutomationRule;
use App\Modules\Core\Models\AutomationRun;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;

function occHeaders($user, $estate): array
{
    return array_merge(bearer($user), ['X-Estate-Id' => (string) $estate->id]);
}

it('creates an occupancy and fires occupancy.created', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    $resident = memberOf($estate, 'resident');
    bindTenant($estate);
    $unit = Unit::create(['label' => 'B-1204']);

    $this->withHeaders(occHeaders($manager, $estate))->postJson("/api/v1/units/{$unit->id}/occupancies", [
        'user_id' => $resident->id, 'role' => 'tenant', 'starts_at' => '2026-08-01T00:00:00Z',
        'rent_amount' => 480000000, 'rent_due_day' => 1, 'rent_frequency' => 'annual',
    ])->assertCreated()->assertJsonPath('data.rent_amount', 480000000);
});

it('closes an occupancy through the clearance checklist, firing the stock automation end to end', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    $resident = memberOf($estate, 'resident');
    bindTenant($estate);

    // Stock rule: occupancy.closing opens the clearance checklist.
    AutomationRule::create([
        'name' => 'Occupancy closing: open clearance',
        'trigger' => 'occupancy.closing',
        'actions' => [['type' => 'open_clearance_checklist']],
        'status' => 'active', 'is_stock' => true,
    ]);

    $unit = Unit::create(['label' => 'B-1204']);
    $occupancy = UnitOccupancy::create(['unit_id' => $unit->id, 'user_id' => $resident->id, 'role' => 'tenant', 'starts_at' => now(), 'status' => 'active']);
    $headers = occHeaders($manager, $estate);

    // First close: opens clearance, status becomes closing, automation fires.
    $this->withHeaders($headers)->postJson("/api/v1/occupancies/{$occupancy->id}/close", ['reason' => 'lease_end'])
        ->assertOk()->assertJsonPath('data.status', 'closing');

    expect(AutomationRun::where('trigger', 'occupancy.closing')->where('outcome', 'completed')->exists())->toBeTrue();

    // Second close: mark every clearance item passed, occupancy finalizes.
    $this->withHeaders($headers)->postJson("/api/v1/occupancies/{$occupancy->id}/close", [
        'reason' => 'lease_end',
        'clearance' => ['debts_settled' => 'passed', 'access_media_returned' => 'passed', 'deposit_reconciled' => 'passed'],
    ])->assertOk()->assertJsonPath('data.status', 'closed');

    expect($occupancy->fresh()->ends_at)->not->toBeNull();
    // The occupancy row is preserved, never deleted.
    expect(UnitOccupancy::withoutEstateScope()->find($occupancy->id))->not->toBeNull();
});

it('abuse: a resident cannot view another resident occupancy (IDOR)', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    $ownerA = memberOf($estate, 'resident');
    $attacker = memberOf($estate, 'resident');
    bindTenant($estate);
    $unit = Unit::create(['label' => 'B-1204']);
    $occupancy = UnitOccupancy::create(['unit_id' => $unit->id, 'user_id' => $ownerA->id, 'role' => 'owner', 'starts_at' => now(), 'status' => 'active']);

    $this->withHeaders(occHeaders($attacker, $estate))->getJson("/api/v1/occupancies/{$occupancy->id}")
        ->assertStatus(403);
});
