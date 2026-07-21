<?php

use App\Modules\Access\Models\AccessCode;
use App\Modules\Access\Models\Vehicle;
use App\Modules\Access\Models\WatchlistEntry;
use App\Modules\Access\Services\AccessCodeService;
use App\Modules\Access\Support\Access;
use App\Modules\Badge\Models\Badge;
use App\Modules\Badge\Services\BadgeService;
use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Core\Automation\Events\OccupancyClosed;
use App\Modules\Core\Models\AutomationRule;

require_once __DIR__.'/../b3_helpers.php';

/*
 * M2 Access: codes, gate verification, screening, watchlist network share, SOS,
 * and the occupancy-close revocation sweep (access.md, checklist b3.md).
 */

beforeEach(function () {
    $this->estate = b3_estate();
    $this->unit = b3_unit($this->estate, '12A');
    $this->resident = b3_member($this->estate, 'resident', $this->unit);
    $this->security = b3_member($this->estate, 'security');
    $this->admin = b3_member($this->estate, 'estate_admin');
    b3_bind_tenant($this->estate);
});

it('mints a single-use code returning the 6-digit and a signed qr token', function () {
    $resp = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/access-codes', [
            'type' => 'single', 'purpose' => 'visitor', 'unit_id' => $this->unit->id,
        ], b3_headers($this->estate, 'code-key-1'))
        ->assertCreated()
        ->assertJsonPath('data.type', 'single')
        ->assertJsonPath('meta.idempotent_replay', false);

    expect($resp->json('data.code'))->toMatch('/^\d{6}$/')
        ->and($resp->json('data.qr_token'))->toStartWith('gate_');

    // Code stored encrypted, never in plaintext at rest.
    $raw = DB::table('access_codes')->where('id', $resp->json('data.id'))->value('code');
    expect($raw)->not->toBe($resp->json('data.code'));
});

it('verifies a valid code with an allow verdict then denies it as exhausted', function () {
    $create = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/access-codes', ['type' => 'single', 'purpose' => 'visitor', 'unit_id' => $this->unit->id], b3_headers($this->estate, 'code-key-2'));
    $code = $create->json('data.code');

    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => $code, 'gate' => 'gate-1'], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.verdict', 'allow')
        ->assertJsonPath('data.unit.label', '12A');

    // Single use is now exhausted.
    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => $code, 'gate' => 'gate-1'], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.verdict', 'deny')
        ->assertJsonPath('data.reason', 'exhausted');
});

it('abuse: an expired code is denied and leaks no visitor PII', function () {
    $service = app(AccessCodeService::class);
    $code = AccessCode::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'created_by' => $this->resident->id,
        'type' => 'single', 'purpose' => 'visitor', 'code' => '654321',
        'code_hash' => $service->codeHash($this->estate->id, '654321'),
        'qr_token_hash' => hash('sha256', 'x'), 'status' => 'active',
        'starts_at' => now()->subDays(3), 'ends_at' => now()->subDay(), 'uses' => 0, 'max_uses' => 1,
    ]);

    $resp = $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => '654321'], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.verdict', 'deny')
        ->assertJsonPath('data.reason', 'expired');

    expect($resp->json('data'))->not->toHaveKey('visitor');
});

it('abuse: an unknown or forged token is denied as unknown', function () {
    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => '000000'], b3_headers($this->estate))
        ->assertJsonPath('data.verdict', 'deny')->assertJsonPath('data.reason', 'unknown');

    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => 'gate_forged.deadbeef'], b3_headers($this->estate))
        ->assertJsonPath('data.verdict', 'deny')->assertJsonPath('data.reason', 'unknown');
});

it('abuse: a resident cannot revoke another residents code (IDOR)', function () {
    $create = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/access-codes', ['type' => 'single', 'purpose' => 'visitor', 'unit_id' => $this->unit->id], b3_headers($this->estate, 'code-key-3'));
    $id = $create->json('data.id');

    $other = b3_member($this->estate, 'resident', b3_unit($this->estate, '9C'));

    $this->withToken(b3_token($other))
        ->postJson("/api/v1/access-codes/{$id}/revoke", [], b3_headers($this->estate))
        ->assertForbidden();
});

it('abuse: a non-member is blocked cross-tenant by the membership gate', function () {
    $other = b3_estate('b3-other');
    $intruder = b3_member($other, 'resident');

    // Present estate A id with a token that is not a member of A.
    $this->withToken(b3_token($intruder))
        ->getJson('/api/v1/access-codes', b3_headers($this->estate))
        ->assertForbidden();
});

it('screens a plate against the watchlist and returns the minimal subset', function () {
    WatchlistEntry::create([
        'estate_id' => $this->estate->id, 'created_by' => $this->admin->id, 'subject_type' => 'plate',
        'plate_normalized' => Access::normalizePlate('LAG-999-XY'), 'reason' => 'Damage',
        'due_process_note' => 'Refused to pay, notified 2026-07-01.', 'categories' => ['property_damage'],
    ]);

    $resp = $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/screening', ['plate' => 'LAG-999-XY'], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.matched', true)
        ->assertJsonPath('data.flag.categories.0', 'property_damage');

    // Minimal subset only: no additional PII about the flagged individual.
    expect($resp->json('data.flag'))->toHaveKeys(['level', 'scope', 'categories', 'note']);

    // A resident (non-gate role) cannot screen.
    $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/screening', ['plate' => 'LAG-999-XY'], b3_headers($this->estate))
        ->assertForbidden();
});

it('requires step-up to share a watchlist entry to the network', function () {
    $entry = WatchlistEntry::create([
        'estate_id' => $this->estate->id, 'created_by' => $this->admin->id, 'subject_type' => 'plate',
        'plate_normalized' => Access::normalizePlate('OGN-1-AA'), 'reason' => 'Damage', 'categories' => [],
    ]);

    $body = ['due_process_note' => 'Documented incident with photos on file.', 'categories' => ['property_damage']];

    $this->withToken(b3_token($this->admin, steppedUp: false))
        ->postJson("/api/v1/watchlist/{$entry->id}/share-network", $body, b3_headers($this->estate))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');

    $resp = $this->withToken(b3_token($this->admin, steppedUp: true))
        ->postJson("/api/v1/watchlist/{$entry->id}/share-network", $body, b3_headers($this->estate))
        ->assertCreated();

    expect($resp->json('data.network_flag_id'))->toStartWith('nf_');
    $this->assertDatabaseHas('network_flags', ['shared_by_estate_id' => $this->estate->id]);
});

it('raises an SOS and writes an audit row', function () {
    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/sos', ['kind' => 'panic', 'note' => 'Intruder'], b3_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.status', 'raised');

    $this->assertDatabaseHas('audit_logs', ['action' => 'sos.raised', 'estate_id' => $this->estate->id]);
});

it('looks up a resident vehicle by plate', function () {
    Vehicle::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'created_by' => $this->resident->id,
        'plate' => 'LAG-123-XY', 'plate_normalized' => Access::normalizePlate('LAG-123-XY'),
        'make' => 'Toyota', 'model' => 'Prado', 'colour' => 'black',
    ]);

    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/plate-lookup', ['plate' => 'lag 123 xy'], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.match', 'resident_vehicle')
        ->assertJsonPath('data.vehicle.make', 'Toyota');
});

it('never grants entry on a valid delivery code (entry-approval invariant)', function () {
    // A purpose:delivery code minted through the M2 engine (Addendum C, SECURITY.md 17).
    $code = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/access-codes', ['type' => 'single', 'purpose' => 'delivery', 'unit_id' => $this->unit->id], b3_headers($this->estate, 'delivery-key-1'))
        ->json('data.code');

    // Verifying it is allow-but-log-only: valid code, entry_grant false, so the
    // Gate Station logs arrival and notifies the resident, never opens a barrier.
    $resp = $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => $code], b3_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.verdict', 'allow')
        ->assertJsonPath('data.purpose', 'delivery')
        ->assertJsonPath('data.entry_grant', false);

    // Every other purpose keeps entry_grant true.
    $visitorCode = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/access-codes', ['type' => 'single', 'purpose' => 'visitor', 'unit_id' => $this->unit->id], b3_headers($this->estate, 'delivery-key-2'))
        ->json('data.code');
    $this->withToken(b3_token($this->security))
        ->postJson('/api/v1/gate/verify', ['input' => $visitorCode], b3_headers($this->estate))
        ->assertJsonPath('data.verdict', 'allow')
        ->assertJsonPath('data.entry_grant', true);
});

it('sweeps codes and badges on occupancy close via the shared action registry', function () {
    // Seed the stock rule that B1 ships (AutomationSeeder) for this estate.
    AutomationRule::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'name' => 'sweep', 'trigger' => 'occupancy.closed',
        'actions' => [['type' => 'revocation_sweep']], 'conditions' => null, 'status' => 'active', 'is_stock' => true,
    ]);

    $occupancy = b3_occupancy($this->estate, $this->unit, $this->resident);
    $service = app(AccessCodeService::class);
    $code = $service->mint($this->resident, $this->estate->id, [
        'type' => 'single', 'purpose' => 'visitor', 'unit_id' => $this->unit->id, 'occupancy_id' => $occupancy->id,
    ]);
    $badge = app(BadgeService::class)->issueForOccupancy($occupancy);

    app(AutomationDispatcher::class)->dispatch(new OccupancyClosed($this->estate->id, ['occupancy_id' => $occupancy->id]));

    expect(AccessCode::withoutEstateScope()->find($code->id)->status)->toBe('revoked')
        ->and(Badge::withoutEstateScope()->find($badge->id)->status)->toBe('REVOKED');
});
