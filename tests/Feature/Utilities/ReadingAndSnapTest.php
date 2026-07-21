<?php

use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterReading;
use App\Modules\Utilities\Models\MeterSnap;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Meter readings (utilities.md, SEC-P2-15) and the degradable Meter Snap seam
 * (checklist items 15, 16). Resident readings are flagged for review; Snap
 * degrades to a designed disabled state with no AI key.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    b2_bind_tenant($this->estate);
    $this->meter = Meter::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'type' => 'power',
        'meter_number' => 'PWR-1', 'status' => 'active', 'tariff_kobo' => 23800, 'balance' => 5_000_000, 'low_balance_kobo' => 0,
    ]);
    MeterReading::create(['estate_id' => $this->estate->id, 'meter_id' => $this->meter->id, 'value' => 100.0, 'consumption' => 0, 'source' => 'import', 'read_at' => now()->subDay()]);
});

it('derives consumption server-side and flags a resident-submitted reading for review', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/meters/'.$this->meter->id.'/readings', ['value' => 142.5, 'read_at' => now()->toIso8601String()], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.consumption', 42.5) // 142.5 - 100.0, server-derived
        ->assertJsonPath('data.source', 'resident')
        ->assertJsonPath('data.flagged_for_review', true);
});

it('rejects a reading below the last value unless rollover is allowed (422)', function () {
    $accountant = b2_member($this->estate, 'accountant');

    $this->withToken(b2_token($accountant))
        ->postJson('/api/v1/meters/'.$this->meter->id.'/readings', ['value' => 50.0, 'read_at' => now()->toIso8601String()], b2_headers($this->estate))
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed');
});

it('degrades Meter Snap to a designed disabled state (200 ai_disabled) with no AI key', function () {
    config()->set('ai.key', null);
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/meters/'.$this->meter->id.'/snap', ['upload_token' => 'utok_anything'], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'ai_disabled')
        ->assertJsonPath('data.fallback', 'POST /meters/'.$this->meter->id.'/readings');

    // No snap row persisted on the degraded path.
    expect(MeterSnap::count())->toBe(0);
});

it('scopes /me/consumption to the caller own meter (object-level)', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/me/consumption?unit_id='.$this->unit->id.'&type=power', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.type', 'power');

    // A resident with no occupancy on any meter gets 404 (nothing they own).
    $stranger = b2_member($this->estate, 'resident');
    $this->withToken(b2_token($stranger))
        ->getJson('/api/v1/me/consumption?unit_id='.$this->unit->id.'&type=power', b2_headers($this->estate))
        ->assertNotFound();
});
