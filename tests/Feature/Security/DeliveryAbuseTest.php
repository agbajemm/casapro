<?php

use App\Modules\Badge\Services\BadgeService;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Identity\Models\UnitOccupancy;

require_once __DIR__.'/../b3_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 11 (SECURITY.md 17).
 *
 * Deliveries are a classic social-engineering vector ("I get delivery"). The
 * load-bearing controls: a delivery code is NEVER an entry grant; a fake-courier
 * walk-up admits no one; custody misrelease to a non-occupant is denied and
 * audited; the guard unit picker returns labels only, no resident PII.
 */

beforeEach(function () {
    $this->estate = b3_estate('sec-del-estate');
    $this->unit = b3_unit($this->estate, 'B-1204');
    $this->otherUnit = b3_unit($this->estate, 'A-0304');
    $this->resident = b3_member($this->estate, 'resident', $this->unit);
    $this->outsider = b3_member($this->estate, 'resident', $this->otherUnit);
    $this->security = b3_member($this->estate, 'security');
    b3_bind_tenant($this->estate);

    $this->residentOccupancy = UnitOccupancy::withoutEstateScope()
        ->where('user_id', $this->resident->id)->where('unit_id', $this->unit->id)->first();
    $this->outsiderOccupancy = UnitOccupancy::withoutEstateScope()
        ->where('user_id', $this->outsider->id)->where('unit_id', $this->otherUnit->id)->first();
});

function secDelBadgeToken(UnitOccupancy $occupancy): string
{
    $service = app(BadgeService::class);

    return $service->present($service->issueForOccupancy($occupancy))['token'];
}

// ---------------------------------------------------------------------------
// Control 2: a delivery code is never an automatic entry grant.
// ---------------------------------------------------------------------------

it('a valid delivery code at the gate is arrival-log-only, never an entry grant', function () {
    $code = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/deliveries', ['unit_id' => $this->unit->id, 'vendor' => 'GIG', 'drop_preference' => 'call_me'], b3_headers($this->estate, 'sd-entry'))
        ->assertCreated()
        ->json('data.access_code.code');

    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => $code, 'gate' => 'gate-1'], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.verdict', 'allow')
        ->assertJsonPath('data.purpose', 'delivery')
        // "allow" means log arrival + notify resident; it MUST NOT open a barrier.
        ->assertJsonPath('data.entry_grant', false);
});

// ---------------------------------------------------------------------------
// Control 2: a fake-courier walk-up with no code admits no one.
// ---------------------------------------------------------------------------

it('a fake-courier walk-up log grants no entry (non-admitting state, no entry grant)', function () {
    $resp = $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/deliveries', ['unit_id' => $this->unit->id, 'vendor' => 'Unknown Courier'], b3_headers($this->estate))
        ->assertCreated();

    // The walk-up is only logged; it never carries an entry grant and never
    // reaches a "collected" (custody-transferred) state on its own.
    expect($resp->json('data.status'))->toBeIn(['expected', 'arrived'])
        ->and($resp->json('data'))->not->toHaveKey('entry_grant');
});

// ---------------------------------------------------------------------------
// Control 3: custody misrelease to a non-occupant is denied and audited.
// ---------------------------------------------------------------------------

it('custody handover to a non-occupant is 403 and writes delivery.handover_denied', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'in_custody', 'custody_at' => now(),
    ]);

    // The outsider occupies a DIFFERENT unit: a valid badge but wrong unit.
    $token = secDelBadgeToken($this->outsiderOccupancy);

    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/handover", [
            'receiving_occupancy_id' => $this->outsiderOccupancy->id, 'badge_token' => $token,
        ], b3_headers($this->estate, 'sd-misrelease'))
        ->assertStatus(403);

    expect(AuditLog::where('action', 'delivery.handover_denied')->where('subject_id', $delivery->id)->exists())->toBeTrue()
        ->and(Delivery::withoutEstateScope()->find($delivery->id)->status)->toBe('in_custody');
});

it('custody handover with a forged badge is 403 and audited', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'kind' => 'walkup',
        'status' => 'in_custody', 'custody_at' => now(),
    ]);

    $this->withToken(b3_token($this->security))
        ->postJson("/api/v1/gate/deliveries/{$delivery->id}/handover", [
            'receiving_occupancy_id' => $this->residentOccupancy->id, 'badge_token' => 'bdg_forged_nonsense',
        ], b3_headers($this->estate, 'sd-forged'))
        ->assertStatus(403);

    expect(AuditLog::where('action', 'delivery.handover_denied')->where('subject_id', $delivery->id)->exists())->toBeTrue();
});

// ---------------------------------------------------------------------------
// Control 5: the guard unit picker returns labels only, no resident PII.
// ---------------------------------------------------------------------------

it('the guard unit picker returns {id,label} only, never resident PII', function () {
    $resp = $this->withToken(b3_token($this->security))
        ->getJson('/api/v1/gate/deliveries/units?search=B-1204', b3_headers($this->estate))
        ->assertOk();

    $row = $resp->json('data.0');
    expect(array_keys($row))->toBe(['id', 'label'])
        ->and($resp->getContent())->not->toContain($this->resident->email)
        ->and($resp->getContent())->not->toContain($this->resident->name);
});
