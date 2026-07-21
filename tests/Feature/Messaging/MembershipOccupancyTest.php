<?php

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\OccupancyCreated;
use App\Modules\Core\Models\AutomationRule;
use App\Modules\Identity\Models\Building;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Messaging\Models\Channel;
use App\Modules\Messaging\Models\ChannelMember;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Services\ChannelMembershipService;

require_once __DIR__.'/MessagingHelpers.php';

function occ_world(): array
{
    $estate = makeEstate('occ-estate');
    $resident = memberOf($estate, 'resident');
    bindTenant($estate);

    $building = Building::create(['estate_id' => $estate->id, 'name' => 'Tower A', 'label' => 'A']);
    $unit = Unit::create(['estate_id' => $estate->id, 'building_id' => $building->id, 'label' => '12A', 'type' => '3br']);
    $occupancy = UnitOccupancy::create([
        'estate_id' => $estate->id, 'unit_id' => $unit->id, 'user_id' => $resident->id,
        'role' => 'tenant', 'status' => 'active', 'starts_at' => now(),
    ]);

    return compact('estate', 'resident', 'building', 'unit', 'occupancy');
}

it('joins the estate and building channels when an occupancy activates', function () {
    $o = occ_world();

    app(ChannelMembershipService::class)->syncOccupancyActivated($o['estate']->id, [
        'occupancy_id' => $o['occupancy']->id,
        'unit_id' => $o['unit']->id,
        'user_id' => $o['resident']->id,
        'role' => 'tenant',
    ]);

    $general = Channel::where('estate_id', $o['estate']->id)->where('type', 'estate')->first();
    $building = Channel::where('estate_id', $o['estate']->id)->where('type', 'building')->first();

    expect(ChannelMember::where('channel_id', $general->id)->where('user_id', $o['resident']->id)->exists())->toBeTrue();
    expect(ChannelMember::where('channel_id', $building->id)->where('user_id', $o['resident']->id)->exists())->toBeTrue();
});

it('excludes a shortlet stayer from resident channels by default', function () {
    $o = occ_world();

    app(ChannelMembershipService::class)->syncOccupancyActivated($o['estate']->id, [
        'occupancy_id' => $o['occupancy']->id,
        'unit_id' => $o['unit']->id,
        'user_id' => $o['resident']->id,
        'role' => 'shortlet_guest',
    ]);

    expect(Channel::where('estate_id', $o['estate']->id)->exists())->toBeFalse();
});

it('removes a closing occupancy from all channels while retaining history', function () {
    $o = occ_world();
    $svc = app(ChannelMembershipService::class);
    $svc->syncOccupancyActivated($o['estate']->id, [
        'occupancy_id' => $o['occupancy']->id, 'unit_id' => $o['unit']->id, 'user_id' => $o['resident']->id, 'role' => 'tenant',
    ]);

    $general = Channel::where('estate_id', $o['estate']->id)->where('type', 'estate')->first();
    $msg = msg_post($general, $o['resident'], 'a message before I leave');

    // Occupancy is now closing (no longer active).
    $o['occupancy']->update(['status' => 'closing']);
    $svc->syncOccupancyClosing($o['estate']->id, ['occupancy_id' => $o['occupancy']->id]);

    expect(ChannelMember::where('user_id', $o['resident']->id)->exists())->toBeFalse();
    expect(Message::find($msg->id))->not->toBeNull(); // history survives
});

it('wires occupancy.created through the ActionRegistry to a channel join', function () {
    $o = occ_world();

    AutomationRule::create([
        'estate_id' => $o['estate']->id,
        'name' => 'M14 join channels',
        'trigger' => 'occupancy.created',
        'conditions' => [],
        'actions' => [['type' => 'messaging.sync_membership']],
        'status' => 'active',
    ]);

    app(AutomationDispatcher::class)->dispatch(new OccupancyCreated($o['estate']->id, [
        'occupancy_id' => $o['occupancy']->id,
        'unit_id' => $o['unit']->id,
        'user_id' => $o['resident']->id,
        'role' => 'tenant',
    ]));

    $general = Channel::where('estate_id', $o['estate']->id)->where('type', 'estate')->first();
    expect(ChannelMember::where('channel_id', $general->id)->where('user_id', $o['resident']->id)->exists())->toBeTrue();
});

it('scopes mention autocomplete to co-members only (enumeration guard)', function () {
    $w = msg_world();

    $ids = $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->getJson("/api/v1/channels/{$w['general']->id}/members?search=")
        ->assertOk()
        ->json('data.*.user_id');

    expect($ids)->toContain($w['bob']->id);
    expect($ids)->not->toContain($w['outsider']->id); // estate member, not a channel co-member
});
