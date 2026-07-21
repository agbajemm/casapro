<?php

use App\Modules\AI\Tools\ToolRegistry;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;

/*
 * SECURITY.md b6 items 2, 3: permission filtering happens at assembly time. A tool
 * the caller is not entitled to is never offered to the model.
 */

it('never offers manager tools to a resident (assembly-time filter)', function () {
    $estate = makeEstate();
    $user = memberOf($estate, 'resident');
    bindTenant($estate);

    $available = app(ToolRegistry::class)->available('manager_copilot', $user, $estate->id);

    expect($available)->toBeEmpty();
});

it('offers the six read-only manager tools to a manager', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);

    $available = app(ToolRegistry::class)->available('manager_copilot', $manager, $estate->id);

    expect($available)->toHaveCount(6);
    $names = array_map(fn ($t) => $t->name(), $available);
    expect($names)->toContain('query_arrears')->toContain('gate_activity')->toContain('staff_attendance');
});

it('offers concierge tools only to a resident who occupies a unit', function () {
    $estate = makeEstate();
    bindTenant($estate);

    $noUnit = memberOf($estate, 'resident');
    expect(app(ToolRegistry::class)->available('concierge', $noUnit, $estate->id))->toBeEmpty();

    $withUnit = memberOf($estate, 'resident');
    $building = Building::withoutEstateScope()->create(['estate_id' => $estate->id, 'name' => 'B', 'label' => 'B']);
    $unit = Unit::create(['estate_id' => $estate->id, 'building_id' => $building->id, 'label' => 'B1']);
    UnitOccupancy::create(['estate_id' => $estate->id, 'unit_id' => $unit->id, 'user_id' => $withUnit->id, 'role' => 'owner', 'starts_at' => now(), 'status' => 'active']);

    expect(app(ToolRegistry::class)->available('concierge', $withUnit, $estate->id))->toHaveCount(7);
});

it('offers no tenant tools on the public tour surface', function () {
    $estate = makeEstate();
    $user = memberOf($estate, 'resident');
    bindTenant($estate);

    expect(app(ToolRegistry::class)->available('tour', $user, $estate->id))->toBeEmpty();
});
