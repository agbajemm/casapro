<?php

use App\Modules\Ops\Models\SosAlert;
use App\Modules\Ops\Models\StaffProfile;
use App\Modules\Ops\Models\Ticket;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M6 Operations: ticket lifecycle and abuse cases (ops.md, checklist items 1, 3).
 */

beforeEach(function () {
    $this->estate = b2_estate('ops-estate');
    $this->unit = b2_unit($this->estate, 'U1');
    b2_bind_tenant($this->estate);
});

it('Ops lets a resident open a ticket and returns SLA data', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/tickets', ['data' => [
            'category' => 'plumbing',
            'priority' => 'high',
            'title' => 'Burst pipe in kitchen',
            'description' => 'Water pooling under the sink.',
            'unit_id' => $this->unit->id,
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.category', 'plumbing')
        ->assertJsonPath('data.sla.breached', false)
        ->assertJsonPath('data.triage.ai_enabled', false);

    expect(Ticket::query()->count())->toBe(1);
});

it('Ops escalates an emergency ticket to an SOS alert', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/tickets', ['data' => [
            'category' => 'fire',
            'title' => 'Smoke on the 4th floor',
            'unit_id' => $this->unit->id,
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.priority', 'emergency');

    $ticket = Ticket::query()->first();
    expect($ticket->sos_alert_id)->not->toBeNull();
    expect(SosAlert::query()->where('source', 'ticket')->count())->toBe(1);
});

it('Ops scopes /me/tickets to the caller and blocks cross-unit ticket reads (IDOR)', function () {
    $owner = b2_member($this->estate, 'resident', $this->unit);
    $otherUnit = b2_unit($this->estate, 'U2');
    $stranger = b2_member($this->estate, 'resident', $otherUnit);

    $mine = Ticket::create([
        'estate_id' => $this->estate->id, 'reported_by' => $owner->id, 'unit_id' => $this->unit->id,
        'category' => 'plumbing', 'priority' => 'normal', 'title' => 'Mine', 'status' => 'open',
    ]);
    Ticket::create([
        'estate_id' => $this->estate->id, 'reported_by' => $stranger->id, 'unit_id' => $otherUnit->id,
        'category' => 'plumbing', 'priority' => 'normal', 'title' => 'Theirs', 'status' => 'open',
    ]);

    // The owner sees only their own ticket on /me/tickets.
    $this->withToken(b2_token($owner))
        ->getJson('/api/v1/me/tickets', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id);

    // The stranger cannot read the owner's ticket by id (IDOR -> 403).
    $this->withToken(b2_token($stranger))
        ->getJson('/api/v1/tickets/'.$mine->id, b2_headers($this->estate))
        ->assertForbidden();
});

it('Ops rejects an illegal ticket status transition with 409', function () {
    $facility = b2_member($this->estate, 'facility');
    $ticket = Ticket::create([
        'estate_id' => $this->estate->id, 'category' => 'plumbing', 'priority' => 'normal',
        'title' => 'Leak', 'status' => 'open',
    ]);

    // open -> closed is not a legal step.
    $this->withToken(b2_token($facility))
        ->postJson('/api/v1/tickets/'.$ticket->id.'/status', ['data' => ['to' => 'closed']], b2_headers($this->estate))
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'conflict');

    // The legal walk succeeds.
    $this->withToken(b2_token($facility))
        ->postJson('/api/v1/tickets/'.$ticket->id.'/status', ['data' => ['to' => 'in_progress']], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');
});

it('Ops accepts a rating only when closed and only from the reporting resident', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);
    $other = b2_member($this->estate, 'resident', b2_unit($this->estate, 'U3'));

    $open = Ticket::create([
        'estate_id' => $this->estate->id, 'reported_by' => $resident->id, 'unit_id' => $this->unit->id,
        'category' => 'plumbing', 'priority' => 'normal', 'title' => 'Open', 'status' => 'open',
    ]);
    $closed = Ticket::create([
        'estate_id' => $this->estate->id, 'reported_by' => $resident->id, 'unit_id' => $this->unit->id,
        'category' => 'plumbing', 'priority' => 'normal', 'title' => 'Closed', 'status' => 'closed', 'closed_at' => now(),
    ]);

    // Not closed -> 409.
    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/tickets/'.$open->id.'/rating', ['data' => ['stars' => 5]], b2_headers($this->estate))
        ->assertStatus(409);

    // Not the reporter -> 403.
    $this->withToken(b2_token($other))
        ->postJson('/api/v1/tickets/'.$closed->id.'/rating', ['data' => ['stars' => 4]], b2_headers($this->estate))
        ->assertForbidden();

    // Reporter on a closed ticket -> accepted.
    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/tickets/'.$closed->id.'/rating', ['data' => ['stars' => 5, 'note' => 'Great work']], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.rating_stars', 5);
});

it('Ops assigns a ticket and notifies the reporting resident', function () {
    $facility = b2_member($this->estate, 'facility');
    $resident = b2_member($this->estate, 'resident', $this->unit);
    $staff = StaffProfile::create(['estate_id' => $this->estate->id, 'name' => 'Tunde', 'role' => 'technician']);
    $ticket = Ticket::create([
        'estate_id' => $this->estate->id, 'reported_by' => $resident->id, 'unit_id' => $this->unit->id,
        'category' => 'plumbing', 'priority' => 'normal', 'title' => 'Leak', 'status' => 'open', 'reference' => 'TKT-000900',
    ]);

    $this->withToken(b2_token($facility))
        ->postJson('/api/v1/tickets/'.$ticket->id.'/assign', ['data' => ['staff_id' => $staff->id]], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.assigned_staff_id', $staff->id);

    $this->assertDatabaseHas('notifications', ['user_id' => $resident->id, 'category' => 'operations']);
});

it('Ops denies a resident the ticket queue but allows operations roles', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);
    $facility = b2_member($this->estate, 'facility');

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/tickets', b2_headers($this->estate))
        ->assertForbidden();

    $this->withToken(b2_token($facility))
        ->getJson('/api/v1/tickets', b2_headers($this->estate))
        ->assertOk();
});

it('Ops denies a member from another estate (cross-tenant 403)', function () {
    $other = b2_estate('ops-estate-b');
    $facility = b2_member($this->estate, 'facility');

    $this->withToken(b2_token($facility))
        ->getJson('/api/v1/tickets', b2_headers($other))
        ->assertForbidden();
});
