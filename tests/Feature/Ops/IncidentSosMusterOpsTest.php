<?php

use App\Modules\Core\Models\AuditLog;
use App\Modules\Ops\Models\Muster;
use App\Modules\Ops\Models\SosAlert;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M6 Operations: incidents, SOS lifecycle, and muster (ops.md, checklist item 6).
 */

beforeEach(function () {
    $this->estate = b2_estate('ops-safety-estate');
    $this->unit = b2_unit($this->estate, 'U1');
    b2_bind_tenant($this->estate);
});

it('Ops logs an incident and writes an audit row', function () {
    $security = b2_member($this->estate, 'security');

    $this->withToken(b2_token($security))
        ->postJson('/api/v1/incidents', ['data' => [
            'category' => 'security', 'title' => 'Perimeter breach', 'severity' => 'high',
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.category', 'security');

    expect(AuditLog::query()->where('action', 'incident.created')->exists())->toBeTrue();
});

it('Ops denies a resident the SOS console (role-gated) and PII stays redacted', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);
    SosAlert::create([
        'estate_id' => $this->estate->id, 'raised_by' => $resident->id, 'source' => 'panic',
        'unit_id' => $this->unit->id, 'category' => 'medical', 'status' => 'raised',
    ]);

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/sos', b2_headers($this->estate))
        ->assertForbidden();
});

it('Ops acknowledges and resolves an SOS with audit rows', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);
    $security = b2_member($this->estate, 'security');
    $sos = SosAlert::create([
        'estate_id' => $this->estate->id, 'raised_by' => $resident->id, 'source' => 'panic',
        'unit_id' => $this->unit->id, 'category' => 'medical', 'status' => 'raised',
    ]);

    // The console presenter never leaks the raiser's name/phone (item 6).
    $this->withToken(b2_token($security))
        ->getJson('/api/v1/sos/'.$sos->id, b2_headers($this->estate))
        ->assertOk()
        ->assertJsonMissingPath('data.raiser_name')
        ->assertJsonMissingPath('data.raiser_phone');

    $this->withToken(b2_token($security))
        ->postJson('/api/v1/sos/'.$sos->id.'/acknowledge', ['data' => []], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'acknowledged');

    $this->withToken(b2_token($security))
        ->postJson('/api/v1/sos/'.$sos->id.'/resolve', ['data' => ['outcome_note' => 'Ambulance dispatched.']], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'resolved');

    expect(AuditLog::query()->where('action', 'sos.acknowledged')->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'sos.resolved')->exists())->toBeTrue();
});

it('Ops runs a muster: start, check-in, and end with live counts', function () {
    $security = b2_member($this->estate, 'security');

    $musterId = $this->withToken(b2_token($security))
        ->postJson('/api/v1/muster/start', ['data' => ['title' => 'Fire drill', 'expected_count' => 2]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.status', 'active')
        ->json('data.id');

    $this->withToken(b2_token($security))
        ->postJson('/api/v1/muster/'.$musterId.'/check-in', ['data' => [
            'unit_id' => $this->unit->id, 'method' => 'manual', 'safe' => true,
        ]], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.counts.safe', 1);

    $this->withToken(b2_token($security))
        ->getJson('/api/v1/muster/'.$musterId, b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.counts.expected', 2)
        ->assertJsonPath('data.counts.unaccounted', 1);

    $this->withToken(b2_token($security))
        ->postJson('/api/v1/muster/'.$musterId.'/end', ['data' => []], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'ended');

    expect(Muster::query()->find($musterId)->status)->toBe('ended');
    expect(AuditLog::query()->where('action', 'muster.started')->exists())->toBeTrue();
});
