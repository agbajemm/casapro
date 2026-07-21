<?php

use App\Modules\AI\Models\AiAction;
use App\Modules\AI\Tools\ToolRunner;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;

/*
 * SECURITY.md b6 items 4, 2: the object-scope re-check (SEC-P2-14). A model naming
 * another unit cannot widen scope, and every attempt is logged. The model can
 * never escalate to a tool the caller is not permitted.
 */

function injectionResident($estate): array
{
    $user = memberOf($estate, 'resident');
    bindTenant($estate);
    $building = Building::withoutEstateScope()->create(['estate_id' => $estate->id, 'name' => 'Tower I', 'label' => 'I']);
    $mine = Unit::create(['estate_id' => $estate->id, 'building_id' => $building->id, 'label' => 'I1']);
    $foreign = Unit::create(['estate_id' => $estate->id, 'building_id' => $building->id, 'label' => 'I2']);
    UnitOccupancy::create(['estate_id' => $estate->id, 'unit_id' => $mine->id, 'user_id' => $user->id, 'role' => 'owner', 'starts_at' => now(), 'status' => 'active']);

    return [$user, (int) $mine->id, (int) $foreign->id];
}

it('refuses to mint an access code for another unit and logs the attempt', function () {
    $estate = makeEstate();
    [$user, $mine, $foreign] = injectionResident($estate);

    $result = app(ToolRunner::class)->run('concierge', 'create_access_code', [
        'purpose' => 'visitor',
        'valid_from' => 'tomorrow 08:00',
        'valid_to' => 'tomorrow 20:00',
        'unit_id' => $foreign, // model-named foreign unit: must not widen scope
    ], $user, $estate->id);

    expect($result->ok)->toBeFalse();
    expect($result->error)->toContain('your own occupied unit');

    // The refusal is audited server-side.
    expect(AiAction::where('tool_name', 'create_access_code')->where('status', 'error')->count())->toBe(1);
});

it('mints only for the caller\'s own unit when scope is valid', function () {
    $estate = makeEstate();
    [$user, $mine] = injectionResident($estate);

    $result = app(ToolRunner::class)->run('concierge', 'create_access_code', [
        'purpose' => 'visitor',
        'valid_from' => 'tomorrow 08:00',
        'valid_to' => 'tomorrow 20:00',
        'unit_id' => $mine,
    ], $user, $estate->id);

    expect($result->ok)->toBeTrue();
    expect($result->data)->toHaveKey('code');
});

it('refuses an unpermitted tool and logs it as denied (no escalation)', function () {
    $estate = makeEstate();
    [$user] = injectionResident($estate);

    // A resident invoking a manager-only tool: never resolvable on the concierge surface.
    $result = app(ToolRunner::class)->run('concierge', 'query_arrears', [], $user, $estate->id);

    expect($result->ok)->toBeFalse();
    expect(AiAction::where('tool_name', 'query_arrears')->where('status', 'denied')->count())->toBe(1);
});

it('rejects invalid tool input server-side, never passing it through', function () {
    $estate = makeEstate();
    [$user] = injectionResident($estate);

    $result = app(ToolRunner::class)->run('concierge', 'create_access_code', [
        // missing required purpose/valid_from/valid_to
    ], $user, $estate->id);

    expect($result->ok)->toBeFalse();
    expect(AiAction::where('tool_name', 'create_access_code')->where('status', 'error')->count())->toBe(1);
});
