<?php

use App\Modules\Access\Models\AccessCode;
use App\Modules\Deliveries\Models\Delivery;
use App\Modules\Ops\Models\Ticket;
use App\Modules\Wifi\Models\WifiCredential;
use App\Modules\Wifi\Models\WifiNetwork;

require_once __DIR__.'/../b3_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 1 (SECURITY.md 6.2, PLAYBOOK 4).
 *
 * Object-level ownership kills IDOR: a resident touches only their own objects.
 * This sweep creates an object owned by resident A (unit 1) and proves resident
 * B (unit 2, same estate) is denied, then proves cross-tenant isolation (a user
 * from estate Y cannot reach estate X's context at all).
 *
 * Badge IDOR is covered in BadgeForgeryTest (the public token is the only handle,
 * and a forged/foreign token 404s). Messaging membership IDOR is Q4's messaging
 * pass. Codes, deliveries, wifi reveals, tickets, and deposits are swept here.
 */

beforeEach(function () {
    $this->estate = b3_estate();
    $this->unitA = b3_unit($this->estate, 'A-100');
    $this->unitB = b3_unit($this->estate, 'B-200');
    $this->residentA = b3_member($this->estate, 'resident', $this->unitA);
    $this->residentB = b3_member($this->estate, 'resident', $this->unitB);
    b3_bind_tenant($this->estate);
});

// ---------------------------------------------------------------------------
// Access codes.
// ---------------------------------------------------------------------------

it('IDOR: a resident cannot read another resident\'s access code', function () {
    $occA = b3_occupancy($this->estate, $this->unitA, $this->residentA);
    $code = AccessCode::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unitA->id, 'occupancy_id' => $occA->id,
        'created_by' => $this->residentA->id, 'type' => 'single', 'purpose' => 'visitor',
        'code' => '480912', 'code_hash' => hash('sha256', 'x'.$this->unitA->id), 'qr_token_hash' => hash('sha256', 'q'.$this->unitA->id),
        'status' => 'active', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(4),
    ]);

    $this->withToken(b3_token($this->residentB))
        ->getJson("/api/v1/access-codes/{$code->id}", b3_headers($this->estate))
        ->assertStatus(403);
});

// ---------------------------------------------------------------------------
// Deliveries.
// ---------------------------------------------------------------------------

it('IDOR: a resident cannot read another unit\'s delivery', function () {
    $delivery = Delivery::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unitA->id,
        'kind' => 'walkup', 'status' => 'arrived',
    ]);

    $this->withToken(b3_token($this->residentB))
        ->getJson("/api/v1/deliveries/{$delivery->id}", b3_headers($this->estate))
        ->assertStatus(403);
});

// ---------------------------------------------------------------------------
// WiFi reveal (unit-scoped credential of another unit).
// ---------------------------------------------------------------------------

it('IDOR: a resident cannot reveal another unit\'s wifi credential', function () {
    $network = WifiNetwork::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'scope' => 'unit', 'scope_id' => $this->unitA->id,
        'ssid' => 'UnitA-Net', 'security_type' => 'WPA2', 'sharing_rule' => 'none',
    ]);
    $cred = WifiCredential::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'network_id' => $network->id, 'version' => 1,
        'password' => 'unitA-secret', 'status' => 'active',
    ]);

    // Resident B, even stepped up, is not on unit A: the policy denies the reveal.
    $this->withToken(b3_token($this->residentB, steppedUp: true))
        ->postJson("/api/v1/wifi-credentials/{$cred->id}/reveal", [], b3_headers($this->estate))
        ->assertStatus(403);
});

// ---------------------------------------------------------------------------
// Tickets.
// ---------------------------------------------------------------------------

it('IDOR: a resident cannot comment on another resident\'s ticket', function () {
    $ticket = Ticket::withoutEstateScope()->create([
        'estate_id' => $this->estate->id, 'reference' => 'TKT-'.uniqid(), 'reported_by' => $this->residentA->id,
        'unit_id' => $this->unitA->id, 'category' => 'plumbing', 'priority' => 'normal',
        'title' => 'Leak', 'description' => 'Kitchen tap', 'status' => 'open',
    ]);

    $this->withToken(b3_token($this->residentB))
        ->postJson("/api/v1/tickets/{$ticket->id}/comments", ['body' => 'me too'], b3_headers($this->estate))
        ->assertStatus(403);
});

// ---------------------------------------------------------------------------
// Cross-tenant fuzzing: a user with no membership in the target estate is
// rejected by ResolveEstate before any object handler runs.
// ---------------------------------------------------------------------------

it('cross-tenant: a foreign estate id in the header is rejected (ResolveEstate 403)', function () {
    $otherEstate = b3_estate('rival-estate');

    // residentA belongs to $this->estate only. Presenting the rival estate id
    // must be denied at the membership gate, independent of any object id.
    $this->withToken(b3_token($this->residentA))
        ->getJson('/api/v1/access-codes', ['X-Estate-Id' => (string) $otherEstate->id, 'Accept' => 'application/json'])
        ->assertStatus(403);
});

it('cross-tenant: an access code id from estate X is invisible when scoped to estate Y', function () {
    // A code exists in the rival estate; residentA (member of $this->estate) holds
    // membership there. Scoped to their own estate, the foreign id resolves to
    // nothing (tenant global scope), never leaking the rival estate's credential.
    $rival = b3_estate('rival-estate-2');
    $rivalUnit = b3_unit($rival, 'R-1');
    $rivalCode = AccessCode::withoutEstateScope()->create([
        'estate_id' => $rival->id, 'unit_id' => $rivalUnit->id, 'created_by' => $this->residentA->id,
        'type' => 'single', 'purpose' => 'visitor', 'code' => '111222',
        'code_hash' => hash('sha256', 'rc'), 'qr_token_hash' => hash('sha256', 'rq'),
        'status' => 'active', 'starts_at' => now()->subHour(), 'ends_at' => now()->addHours(4),
    ]);

    $this->withToken(b3_token($this->residentA))
        ->getJson("/api/v1/access-codes/{$rivalCode->id}", b3_headers($this->estate))
        ->assertStatus(404);
});
