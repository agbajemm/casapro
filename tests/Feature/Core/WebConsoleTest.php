<?php

use App\Modules\Core\Models\Approval;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Inertia\Testing\AssertableInertia;

/*
 * Browser-facing console surfaces (ORCH-003): the estate console must be fed
 * real page props (units, approvals) and every console route must hold the
 * staff-only and tenant boundaries. Complements WebLoginTest (session auth).
 */

function consoleEstate(): array
{
    $estate = makeEstate('console-est');
    $building = Building::create(['estate_id' => $estate->id, 'name' => 'Tower A']);
    $unit = Unit::create([
        'estate_id' => $estate->id,
        'building_id' => $building->id,
        'block' => 'A',
        'floor' => '12',
        'label' => '12A',
        'type' => 'apartment',
    ]);

    return [$estate, $unit];
}

it('feeds the units roster and approvals count to estate staff', function () {
    [$estate, $unit] = consoleEstate();
    $admin = memberOf($estate, 'estate_admin');
    $resident = memberOf($estate, 'resident');
    UnitOccupancy::create([
        'estate_id' => $estate->id,
        'unit_id' => $unit->id,
        'user_id' => $resident->id,
        'role' => 'owner',
        'status' => 'active',
        'starts_at' => now(),
    ]);
    Approval::create([
        'estate_id' => $estate->id,
        'action' => 'occupancy.close',
        'payload' => [],
        'required_role' => 'estate_manager',
        'requires_step_up' => false,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get("/e/{$estate->slug}/console")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Identity/Units')
            ->has('units', 1)
            ->where('units.0.label', '12A')
            ->where('units.0.status', 'occupied')
            ->where('approvalsCount', 1));
});

it('renders the pending approvals inbox for estate staff', function () {
    [$estate] = consoleEstate();
    $manager = memberOf($estate, 'estate_manager');
    Approval::create([
        'estate_id' => $estate->id,
        'action' => 'invoice.waive',
        'payload' => [],
        'required_role' => 'estate_admin',
        'requires_step_up' => true,
        'status' => 'pending',
    ]);

    $this->actingAs($manager)
        ->get("/e/{$estate->slug}/console/approvals")
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Identity/Approvals')
            ->has('approvals', 1)
            ->where('approvals.0.action', 'invoice.waive')
            ->where('approvals.0.requires_step_up', true));
});

it('abuse: a resident cannot open the estate console or approvals inbox', function () {
    [$estate] = consoleEstate();
    $resident = memberOf($estate, 'resident');

    $this->actingAs($resident)->get("/e/{$estate->slug}/console")->assertForbidden();
    $this->actingAs($resident)->get("/e/{$estate->slug}/console/approvals")->assertForbidden();
});

it('abuse: staff of another estate cannot open this estate console', function () {
    [$estate] = consoleEstate();
    $other = makeEstate('other-est');
    $outsider = memberOf($other, 'estate_admin');

    $this->actingAs($outsider)->get("/e/{$estate->slug}/console")->assertForbidden();
});

it('feeds platform metrics and the estates directory to the HQ admin', function () {
    consoleEstate();
    $hq = makeHqAdmin();

    $this->actingAs($hq)
        ->get('/hq')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('HQ/Metrics')
            ->where('metrics.estates.total', 1)
            ->where('metrics.units', 1)
            ->has('aiUsage.totals'));

    $this->actingAs($hq)
        ->get('/hq/estates')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('HQ/Estates/Index')
            ->has('estates', 1)
            ->where('estates.0.slug', 'console-est'));

    $this->actingAs($hq)->get('/hq/estates/new')->assertOk();
});

it('abuse: an estate admin cannot open the HQ surfaces', function () {
    [$estate] = consoleEstate();
    $admin = memberOf($estate, 'estate_admin');

    $this->actingAs($admin)->get('/hq')->assertForbidden();
    $this->actingAs($admin)->get('/hq/estates')->assertForbidden();
});
