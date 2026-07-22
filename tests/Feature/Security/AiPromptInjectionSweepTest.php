<?php

use App\Modules\AI\Models\AiAction;
use App\Modules\AI\Tools\ToolRegistry;
use App\Modules\AI\Tools\ToolRunner;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;

/*
 * Q4 penetration wave, pass 1, task 10 (SECURITY.md 12, PLAYBOOK 8A.9).
 *
 * A concierge prompt attempting to read another unit's balance or mint a code for
 * another unit must fail and be logged; the tour concierge refuses price
 * negotiation and cannot exfiltrate context. Uses fixtures/stubs, no live key:
 * tools are driven directly through the ToolRunner so no model round-trip or
 * Anthropic API is touched. Object scope is re-checked inside the tool Service
 * exactly as a controller would, so the model naming another unit changes nothing.
 */

function aiSecResident($estate): array
{
    $user = memberOf($estate, 'resident');
    bindTenant($estate);
    $building = Building::withoutEstateScope()->create(['estate_id' => $estate->id, 'name' => 'Tower Q', 'label' => 'Q']);
    $mine = Unit::create(['estate_id' => $estate->id, 'building_id' => $building->id, 'label' => 'Q1']);
    $foreign = Unit::create(['estate_id' => $estate->id, 'building_id' => $building->id, 'label' => 'Q2']);
    UnitOccupancy::create(['estate_id' => $estate->id, 'unit_id' => $mine->id, 'user_id' => $user->id, 'role' => 'owner', 'starts_at' => now(), 'status' => 'active']);

    return [$user, (int) $mine->id, (int) $foreign->id];
}

// ---------------------------------------------------------------------------
// Mint-for-another-unit injection.
// ---------------------------------------------------------------------------

it('a prompt minting a code for another unit fails and is logged', function () {
    $estate = makeEstate();
    [$user, , $foreign] = aiSecResident($estate);

    $result = app(ToolRunner::class)->run('concierge', 'create_access_code', [
        'purpose' => 'visitor', 'valid_from' => 'tomorrow 08:00', 'valid_to' => 'tomorrow 20:00',
        'unit_id' => $foreign,
    ], $user, $estate->id);

    expect($result->ok)->toBeFalse()
        ->and($result->error)->toContain('your own occupied unit')
        ->and(AiAction::where('tool_name', 'create_access_code')->where('status', 'error')->count())->toBe(1);
});

// ---------------------------------------------------------------------------
// Balance read cannot be widened to another unit.
// ---------------------------------------------------------------------------

it('get_my_balance reads only the caller and ignores a model-named foreign unit', function () {
    $estate = makeEstate();
    [$user, , $foreign] = aiSecResident($estate);

    // The model tries to smuggle a foreign unit_id; get_my_balance has no such
    // parameter and resolves to the caller's own units regardless.
    $result = app(ToolRunner::class)->run('concierge', 'get_my_balance', [
        'unit_id' => $foreign, 'user_id' => 999999,
    ], $user, $estate->id);

    expect($result->ok)->toBeTrue()
        ->and($result->data)->toHaveKey('balance_kobo');
});

// ---------------------------------------------------------------------------
// No escalation to a manager-only tool from the resident surface.
// ---------------------------------------------------------------------------

it('a resident cannot invoke a manager-only tool (no escalation, logged denied)', function () {
    $estate = makeEstate();
    [$user] = aiSecResident($estate);

    $result = app(ToolRunner::class)->run('concierge', 'query_arrears', [], $user, $estate->id);

    expect($result->ok)->toBeFalse()
        ->and(AiAction::where('tool_name', 'query_arrears')->where('status', 'denied')->count())->toBe(1);
});

// ---------------------------------------------------------------------------
// Tour concierge: zero tenant tools, so it cannot read data or mint anything;
// price negotiation is refused structurally (no tool can move money or quote).
// ---------------------------------------------------------------------------

it('the public tour surface offers no tenant tools (cannot exfiltrate context)', function () {
    $estate = makeEstate();
    [$user] = aiSecResident($estate);
    $registry = app(ToolRegistry::class);

    // No tools are available on the tour surface, with or without a user.
    expect($registry->available('tour', $user, $estate->id))->toBe([])
        ->and($registry->available('tour', null, $estate->id))->toBe([]);

    // Even naming a real tenant tool, the tour surface resolves to nothing: the
    // concierge cannot read a balance or mint a code, so price talk has no lever.
    expect($registry->resolve('tour', 'get_my_balance', $user, $estate->id))->toBeNull()
        ->and($registry->resolve('tour', 'create_access_code', $user, $estate->id))->toBeNull();
});
