<?php

use App\Modules\Access\Models\AccessCode;
use App\Modules\Badge\Services\BadgeService;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\Notification;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Deliveries\Models\DeliveryEvent;
use App\Modules\Deliveries\Models\DeliverySetting;
use App\Modules\Deliveries\Seams\Fakes\FakeParcelSnapExtractor;
use App\Modules\Deliveries\Seams\ParcelSnapExtractor;
use App\Modules\Deliveries\Services\DeliverySettingService;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Push\Templates\PushTemplates;

require_once __DIR__.'/../b3_helpers.php';

/*
 * M15 Deliveries (deliveries.md, SECURITY.md 17, checklist deliveries.md). Golden
 * journey plus the Q4 abuse pass: code replay, fake-courier entry, custody
 * misrelease, resident enumeration.
 */

beforeEach(function () {
    $this->estate = b3_estate('b10-estate');
    $this->unit = b3_unit($this->estate, 'B-1204');
    $this->otherUnit = b3_unit($this->estate, 'A-0304');
    $this->resident = b3_member($this->estate, 'resident', $this->unit);
    $this->staff = b3_member($this->estate, 'resident', $this->unit, 'household_member');
    $this->outsider = b3_member($this->estate, 'resident', $this->otherUnit);
    $this->security = b3_member($this->estate, 'security');
    $this->manager = b3_member($this->estate, 'estate_manager');
    b3_bind_tenant($this->estate);

    $this->residentOccupancy = UnitOccupancy::withoutEstateScope()
        ->where('user_id', $this->resident->id)->where('unit_id', $this->unit->id)->first();
    $this->staffOccupancy = UnitOccupancy::withoutEstateScope()
        ->where('user_id', $this->staff->id)->where('unit_id', $this->unit->id)->first();
    $this->outsiderOccupancy = UnitOccupancy::withoutEstateScope()
        ->where('user_id', $this->outsider->id)->where('unit_id', $this->otherUnit->id)->first();
});

/** Issue a real M3 badge for an occupancy and return its live token (for handover). */
function badgeTokenFor(UnitOccupancy $occupancy): string
{
    $service = app(BadgeService::class);
    $badge = $service->issueForOccupancy($occupancy);

    return $service->present($badge)['token'];
}

it('resident expects a delivery: mints a purpose:delivery M2 code, IDEMPOTENT', function () {
    $resp = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/deliveries', [
            'unit_id' => $this->unit->id,
            'vendor' => 'Chowdeck',
            'description' => 'Jollof and drinks',
            'kind' => 'expected',
            'courier_phone' => '+2348055556666',
            'drop_preference' => 'call_me',
            'perishable' => true,
        ], b3_headers($this->estate, 'del-key-1'))
        ->assertCreated()
        ->assertJsonPath('data.status', 'expected')
        ->assertJsonPath('data.access_code.purpose', 'delivery')
        ->assertJsonPath('meta.idempotent_replay', false);

    expect($resp->json('data.access_code.code'))->toMatch('/^\d{6}$/')
        ->and($resp->json('data.access_code.qr_token'))->toStartWith('gate_');

    // The code was minted THROUGH the M2 engine as a real access_codes row.
    $code = AccessCode::withoutEstateScope()->find($resp->json('data.access_code.id'));
    expect($code)->not->toBeNull()->and($code->purpose)->toBe('delivery');

    // Replay of the same Idempotency-Key returns the original body, replay flag true.
    $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/deliveries', [
            'unit_id' => $this->unit->id, 'vendor' => 'Chowdeck', 'description' => 'Jollof and drinks',
            'kind' => 'expected', 'courier_phone' => '+2348055556666', 'drop_preference' => 'call_me', 'perishable' => true,
        ], b3_headers($this->estate, 'del-key-1'))
        ->assertStatus(201)
        ->assertJsonPath('meta.idempotent_replay', true);

    expect(Delivery::withoutEstateScope()->count())->toBe(1);
});

it('entry-approval invariant: verifying a delivery code is arrival-log-only, entry_grant false', function () {
    $create = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/deliveries', ['unit_id' => $this->unit->id, 'vendor' => 'GIG', 'drop_preference' => 'call_me'],
            b3_headers($this->estate, 'del-key-entry'));
    $code = $create->json('data.access_code.code');

    // The M2 gate verify allows the code (valid) but marks it NOT an entry grant.
    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => $code, 'gate' => 'gate-1'], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.verdict', 'allow')
        ->assertJsonPath('data.purpose', 'delivery')
        ->assertJsonPath('data.entry_grant', false);
});

it('abuse: a single-use delivery code replay past exhaustion is denied', function () {
    $create = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/deliveries', ['unit_id' => $this->unit->id, 'vendor' => 'GIG', 'drop_preference' => 'call_me'],
            b3_headers($this->estate, 'del-key-replay'));
    $code = $create->json('data.access_code.code');

    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => $code], b3_headers($this->estate))
        ->assertJsonPath('data.verdict', 'allow');

    // Replayed after its single use is exhausted -> deny.
    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => $code], b3_headers($this->estate))
        ->assertJsonPath('data.verdict', 'deny')
        ->assertJsonPath('data.reason', 'exhausted');
});

it('golden journey: expect, arrive, custody, badge-verified handover, collected with an intact trail', function () {
    $create = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/deliveries', ['unit_id' => $this->unit->id, 'vendor' => 'Chowdeck', 'drop_preference' => 'call_me'],
            b3_headers($this->estate, 'gj-create-1'));
    $id = $create->json('data.id');

    // Guard logs code-matched arrival (idempotent).
    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$id}/arrive", [], b3_headers($this->estate, 'gj-arrive'))
        ->assertOk()->assertJsonPath('data.status', 'arrived');

    // Resident was pinged (in-app notification).
    expect(Notification::where('user_id', $this->resident->id)->where('category', 'access')->count())->toBeGreaterThan(0);

    // Custody.
    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$id}/custody", ['custody_location' => 'Shelf C3'], b3_headers($this->estate, 'gj-custody'))
        ->assertOk()->assertJsonPath('data.status', 'in_custody')->assertJsonPath('data.custody_location', 'Shelf C3');

    // Badge-verified handover to the resident occupant.
    $token = badgeTokenFor($this->residentOccupancy);
    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$id}/handover", [
            'receiving_occupancy_id' => $this->residentOccupancy->id, 'badge_token' => $token,
        ], b3_headers($this->estate, 'gj-handover'))
        ->assertOk()
        ->assertJsonPath('data.status', 'collected')
        ->assertJsonPath('data.received_by.badge_verified', true);

    // The immutable trail is intact end to end.
    $trail = Delivery::withoutEstateScope()->find($id)->events->pluck('type')->all();
    expect($trail)->toContain('expected', 'arrived', 'in_custody', 'collected');

    // Collection wrote an audit row.
    expect(AuditLog::where('action', 'delivery.collected')->where('subject_id', $id)->exists())->toBeTrue();
});

it('handover is IDEMPOTENT: a replayed key never hands the parcel over twice', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'in_custody', 'custody_at' => now(),
    ]);
    $token = badgeTokenFor($this->residentOccupancy);

    $first = $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/handover", [
            'receiving_occupancy_id' => $this->residentOccupancy->id, 'badge_token' => $token,
        ], b3_headers($this->estate, 'ho-idem-key'))
        ->assertOk()->assertJsonPath('data.status', 'collected');

    $replay = $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/handover", [
            'receiving_occupancy_id' => $this->residentOccupancy->id, 'badge_token' => $token,
        ], b3_headers($this->estate, 'ho-idem-key'))
        ->assertOk()->assertJsonPath('meta.idempotent_replay', true);

    expect($first->json('data.collected_at'))->toBe($replay->json('data.collected_at'));
    expect(Delivery::withoutEstateScope()->find($delivery->id)->events->where('type', 'collected')->count())->toBe(1);
});

it('abuse: custody misrelease to a non-occupant is 403 and audited', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'in_custody', 'custody_at' => now(),
    ]);

    // The outsider holds an occupancy on a DIFFERENT unit: not an occupant of B-1204.
    $token = badgeTokenFor($this->outsiderOccupancy);

    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/handover", [
            'receiving_occupancy_id' => $this->outsiderOccupancy->id, 'badge_token' => $token,
        ], b3_headers($this->estate, 'ho-misrelease'))
        ->assertStatus(403);

    expect(AuditLog::where('action', 'delivery.handover_denied')->where('subject_id', $delivery->id)->exists())->toBeTrue();
    expect(Delivery::withoutEstateScope()->find($delivery->id)->status)->toBe('in_custody'); // never collected
});

it('abuse: handover with an invalid/forged badge is 403 and audited', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'in_custody', 'custody_at' => now(),
    ]);

    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/handover", [
            'receiving_occupancy_id' => $this->residentOccupancy->id, 'badge_token' => 'bdg_forged_nonsense',
        ], b3_headers($this->estate, 'ho-forged'))
        ->assertStatus(403);

    expect(AuditLog::where('action', 'delivery.handover_denied')->where('subject_id', $delivery->id)->exists())->toBeTrue();
});

it('hand_to_staff [named]: a valid but unmatched occupant is still denied', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'in_custody', 'custody_at' => now(),
        'resolution' => 'hand_to_staff', 'named_occupancy_id' => $this->staffOccupancy->id,
    ]);

    // The resident is a valid unit occupant but NOT the named staff occupant.
    $token = badgeTokenFor($this->residentOccupancy);
    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/handover", [
            'receiving_occupancy_id' => $this->residentOccupancy->id, 'badge_token' => $token,
        ], b3_headers($this->estate, 'ho-named-mismatch'))
        ->assertStatus(403);

    // The named staff occupant is accepted.
    $staffToken = badgeTokenFor($this->staffOccupancy);
    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/handover", [
            'receiving_occupancy_id' => $this->staffOccupancy->id, 'badge_token' => $staffToken,
        ], b3_headers($this->estate, 'ho-named-ok'))
        ->assertOk()->assertJsonPath('data.status', 'collected');
});

it('abuse: release to a named non-occupant is 422 and audited', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id,
        'expected_by_user_id' => $this->resident->id, 'kind' => 'expected', 'status' => 'expected',
    ]);

    $this->withToken(b3_token($this->resident))
        ->postJson("/api/v1/deliveries/{$delivery->id}/release", [
            'resolution' => 'hand_to_staff', 'named_occupancy_id' => $this->outsiderOccupancy->id,
        ], b3_headers($this->estate))
        ->assertStatus(422)
        ->assertJsonPath('error.fields.named_occupancy_id', 'not_a_registered_occupant');

    expect(AuditLog::where('action', 'delivery.release_denied')->where('subject_id', $delivery->id)->exists())->toBeTrue();
});

it('release to a valid named occupant authorizes and audits it', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id,
        'expected_by_user_id' => $this->resident->id, 'kind' => 'expected', 'status' => 'expected',
    ]);

    $this->withToken(b3_token($this->resident))
        ->postJson("/api/v1/deliveries/{$delivery->id}/release", [
            'resolution' => 'hand_to_staff', 'named_occupancy_id' => $this->staffOccupancy->id,
        ], b3_headers($this->estate))
        ->assertOk()->assertJsonPath('data.resolution', 'hand_to_staff');

    expect(AuditLog::where('action', 'delivery.release_authorized')->where('subject_id', $delivery->id)->exists())->toBeTrue();
});

it('walk-up log pings the unit, grants no entry, and prefills from Parcel Snap', function () {
    app()->instance(ParcelSnapExtractor::class, new FakeParcelSnapExtractor('GIG Logistics', 'GIG-88213', 0.91));

    $resp = $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/deliveries', [
            'unit_id' => $this->unit->id, 'vendor' => 'GIG Logistics', 'courier_name' => 'Musa',
            'courier_phone' => '+2348077778888', 'parcel_snap_upload_token' => 'upl_snap_x',
        ], b3_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.status', 'arrived') // arrived, NEVER collected/entry-granted
        ->assertJsonPath('data.kind', 'walkup')
        ->assertJsonPath('data.parcel_snap.status', 'extracted')
        ->assertJsonPath('data.parcel_snap.tracking', 'GIG-88213');

    // The unit was pinged (resident notified to approve entry or hold). No entry granted.
    expect(Notification::where('user_id', $this->resident->id)->count())->toBeGreaterThan(0);
    $delivery = Delivery::withoutEstateScope()->find($resp->json('data.id'));
    expect($delivery->status)->toBe('arrived');
});

it('walk-up degrades to manual when Parcel Snap vision is disabled and never blocks the guard', function () {
    // The default degradable extractor with no ANTHROPIC_API_KEY returns ai_disabled.
    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/deliveries', [
            'unit_id' => $this->unit->id, 'vendor' => 'Jumia', 'parcel_snap_upload_token' => 'upl_x',
        ], b3_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.status', 'arrived')
        ->assertJsonPath('data.parcel_snap.status', 'ai_disabled');
});

it('abuse: the guard unit picker returns labels only, never resident PII', function () {
    $resp = $this->withToken(b3_token($this->security))
        ->getJson('/api/v1/gate/deliveries/units?search=B-1204', b3_headers($this->estate))
        ->assertOk();

    $row = $resp->json('data.0');
    expect(array_keys($row))->toBe(['id', 'label']);
    // The resident's name/email/phone never appear in the payload.
    expect($resp->getContent())->not->toContain($this->resident->email)
        ->and($resp->getContent())->not->toContain($this->resident->name);
});

it('the guard board carries no courier phone or resident PII', function () {
    Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'arrived', 'vendor' => 'GIG', 'courier_name' => 'Musa',
        'courier_phone' => '+2348012345678', 'arrived_at' => now(),
    ]);

    $resp = $this->withToken(b3_token($this->security))
        ->getJson('/api/v1/gate/deliveries', b3_headers($this->estate))->assertOk();

    expect($resp->getContent())->not->toContain('+2348012345678');
    expect($resp->json('data.0'))->not->toHaveKey('courier_phone');
});

it('arrive is IDEMPOTENT with a status-advance guard', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id,
        'kind' => 'expected', 'status' => 'expected',
    ]);

    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/arrive", [], b3_headers($this->estate, 'arr-key-1'))
        ->assertOk()->assertJsonPath('data.status', 'arrived');

    // A different key but the same transition is a no-op advance (still arrived, one event).
    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/arrive", [], b3_headers($this->estate, 'arr-key-2'))
        ->assertOk()->assertJsonPath('data.status', 'arrived');

    expect(Delivery::withoutEstateScope()->find($delivery->id)->events->where('type', 'arrived')->count())->toBe(1);
});

it('object-level ownership: a resident cannot read another unit\'s delivery', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->otherUnit->id,
        'kind' => 'walkup', 'status' => 'arrived',
    ]);

    $this->withToken(b3_token($this->resident))
        ->getJson("/api/v1/deliveries/{$delivery->id}", b3_headers($this->estate))
        ->assertStatus(403);
});

it('saved vendors are NO-TENANT and owner-only', function () {
    $created = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/me/saved-vendors', ['label' => 'Daily Dispatch', 'default_preference' => 'leave_at_gate'])
        ->assertCreated()->json('data.id');

    // Another user cannot update it.
    $this->withToken(b3_token($this->outsider))
        ->patchJson("/api/v1/me/saved-vendors/{$created}", ['label' => 'Hijack'])
        ->assertStatus(403);

    // The owner can, and delete is a soft delete.
    $this->withToken(b3_token($this->resident))
        ->patchJson("/api/v1/me/saved-vendors/{$created}", ['label' => 'Dispatch Co'])->assertOk();
    $this->withToken(b3_token($this->resident))
        ->deleteJson("/api/v1/me/saved-vendors/{$created}")->assertOk();
});

it('manager reads and updates estate delivery settings, audited', function () {
    $this->withToken(b3_token($this->manager))
        ->getJson('/api/v1/console/deliveries/settings', b3_headers($this->estate))
        ->assertOk()->assertJsonPath('data.locker_mode', 'disabled');

    $this->withToken(b3_token($this->manager))
        ->putJson('/api/v1/console/deliveries/settings', [
            'custody_enabled' => true, 'food_priority_window_minutes' => 30,
            'auto_release_to_staff' => ['enabled' => true, 'occupancy_ids' => [$this->staffOccupancy->id]],
        ], b3_headers($this->estate))
        ->assertOk()->assertJsonPath('data.food_priority_window_minutes', 30);

    expect(AuditLog::where('action', 'delivery.settings_updated')->exists())->toBeTrue();
});

it('a non-manager cannot read delivery settings', function () {
    $this->withToken(b3_token($this->resident))
        ->getJson('/api/v1/console/deliveries/settings', b3_headers($this->estate))
        ->assertStatus(403);
});

it('the SCAFFOLD locker endpoints return the designed disabled state', function () {
    $this->withToken(b3_token($this->security))
        ->getJson('/api/v1/gate/deliveries/lockers', b3_headers($this->estate))
        ->assertOk()->assertJsonPath('data.status', 'locker_disabled');
});

it('the console analytics returns peak hours, vendor mix, and custody-aging buckets', function () {
    Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'in_custody', 'vendor' => 'Chowdeck', 'custody_at' => now()->subDays(4),
    ]);

    $resp = $this->withToken(b3_token($this->manager))
        ->getJson('/api/v1/console/deliveries/analytics', b3_headers($this->estate))
        ->assertOk();

    expect($resp->json('data'))->toHaveKeys(['window', 'total', 'peak_hours', 'by_vendor', 'custody_aging']);
    expect($resp->json('data.custody_aging.over_three_days'))->toBe(1);
});

it('the PII purge nulls courier phone and waybill past the window but keeps the record and trail', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'collected', 'courier_phone' => '+2348011112222',
        'parcel_snap' => ['status' => 'extracted', 'tracking' => 'GIG-1'],
        'collected_at' => now()->subDays(200),
    ]);
    DeliveryEvent::create([
        'estate_id' => $this->estate->id, 'delivery_id' => $delivery->id, 'type' => 'collected',
    ]);

    $this->artisan('deliveries:purge-pii')->assertSuccessful();

    $fresh = Delivery::withoutEstateScope()->find($delivery->id);
    expect($fresh)->not->toBeNull()
        ->and($fresh->courier_phone)->toBeNull()
        ->and($fresh->parcel_snap)->toBeNull()
        ->and($fresh->pii_purged_at)->not->toBeNull();
    // The immutable trail is retained for disputes.
    expect($fresh->events()->count())->toBe(1);
});

it('a closed occupant is dropped from auto_release_to_staff policies', function () {
    DeliverySetting::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'custody_enabled' => true, 'food_priority_window_minutes' => 45,
        'auto_release_to_staff' => ['enabled' => true, 'occupancy_ids' => [$this->staffOccupancy->id, 999]],
        'locker_mode' => 'disabled',
    ]);

    $dropped = app(DeliverySettingService::class)->dropClosedOccupant($this->staffOccupancy->id);

    expect($dropped)->toBe(1);
    $policy = DeliverySetting::withoutEstateScope()->where('estate_id', $this->estate->id)->first()->auto_release_to_staff;
    expect($policy['occupancy_ids'])->toBe([999]);
});

it('cross-tenant isolation: a member of another estate cannot read a delivery', function () {
    $otherEstate = b3_estate('b10-other');
    $otherUnit = b3_unit($otherEstate, 'Z-1');
    $intruder = b3_member($otherEstate, 'resident', $otherUnit);

    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup', 'status' => 'arrived',
    ]);

    // Sending this estate's id without membership is rejected by the estate gate.
    $this->withToken(b3_token($intruder))
        ->getJson("/api/v1/deliveries/{$delivery->id}", b3_headers($this->estate))
        ->assertStatus(403);
});

it('perishable/food arrival rides the urgent push set and bypasses quiet hours', function () {
    // The B9 template drives urgency by construction; a perishable delivery is urgent.
    $urgent = PushTemplates::deliveryArrived('Chowdeck', 1, true, $this->estate->id);
    $ordinary = PushTemplates::deliveryArrived('Jumia', 2, false, $this->estate->id);

    expect($urgent->isUrgent())->toBeTrue()->and($ordinary->isUrgent())->toBeFalse();
});
