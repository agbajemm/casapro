<?php

use App\Modules\Badge\Models\Badge;
use App\Modules\Badge\Services\BadgeService;
use App\Modules\Badge\Services\BadgeTokenService;

require_once __DIR__.'/../b3_helpers.php';

/*
 * M3 Verifiable Badge: issue, public verification (public subset, uniform-time),
 * forgery, rotation floor, and die-on-close (badge.md, checklist b3.md).
 */

beforeEach(function () {
    $this->estate = b3_estate();
    $this->unit = b3_unit($this->estate, '12A');
    $this->resident = b3_member($this->estate, 'resident', $this->unit);
    b3_bind_tenant($this->estate);
});

it('issues the caller badge with a signed token, verify url, and liveness', function () {
    $resp = $this->withToken(b3_token($this->resident))
        ->getJson('/api/v1/me/badge')
        ->assertOk()
        ->assertJsonPath('data.status', 'ACTIVE')
        ->assertJsonPath('data.display.liveness', true);

    expect($resp->json('data.token'))->toStartWith('bdg_')
        ->and($resp->json('data.verify_url'))->toContain('/v/bdg_')
        ->and($resp->json('data.freshness.ttl_seconds'))->toBe(86400);
});

it('verifies a public badge token returning only the public first-name subset', function () {
    $token = $this->withToken(b3_token($this->resident))->getJson('/api/v1/me/badge')->json('data.token');

    $resp = $this->getJson('/v/'.$token.'.json')
        ->assertOk()
        ->assertJsonPath('data.status', 'ACTIVE');

    // Public subset only: first name, no surname/unit/role/phone/email.
    expect($resp->json('data'))->toHaveKey('first_name')
        ->and($resp->json('data'))->not->toHaveKeys(['name', 'unit', 'role', 'phone', 'email']);
});

it('abuse: an invalid or forged token returns 404 with status INVALID', function () {
    $this->getJson('/v/bdg_deadbeefdeadbeef.json')
        ->assertStatus(404)
        ->assertJsonPath('data.status', 'INVALID');

    // A token whose signature does not derive from any stored seed fails.
    $this->getJson('/v/bdg_'.str_repeat('a', 40).'.json')
        ->assertStatus(404)
        ->assertJsonPath('data.status', 'INVALID');
});

it('dies instantly on occupancy close: every past token fails verification', function () {
    $token = $this->withToken(b3_token($this->resident))->getJson('/api/v1/me/badge')->json('data.token');
    $this->getJson('/v/'.$token.'.json')->assertOk();

    $occupancy = b3_occupancy($this->estate, $this->unit, $this->resident);
    app(BadgeService::class)->revokeForOccupancy($occupancy->id);

    // The seed is cleared, so the previously valid token now 404s.
    $this->getJson('/v/'.$token.'.json')
        ->assertStatus(404)
        ->assertJsonPath('data.status', 'INVALID');

    expect(Badge::withoutEstateScope()->where('occupancy_id', $occupancy->id)->first()->status)->toBe('REVOKED');
});

it('honors the 24h rotation floor on a client-forced rotate', function () {
    $first = $this->withToken(b3_token($this->resident))->getJson('/api/v1/me/badge')->json('data.token');

    // A forced client rotate inside the floor returns the current token unchanged.
    $rotated = $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/me/badge/rotate', [], [])
        ->assertOk()
        ->json('data.token');

    expect($rotated)->toBe($first);
});

it('rotates the token when forced past the floor and honors the overlap grace', function () {
    $service = app(BadgeService::class);
    $tokens = app(BadgeTokenService::class);
    $occupancy = b3_occupancy($this->estate, $this->unit, $this->resident);
    $badge = $service->issueForOccupancy($occupancy);
    $old = $tokens->tokenFor($badge);

    // Advance the clock so the forced daily rotation produces a fresh token.
    $this->travel(2)->days();
    $service->rotate($badge, force: true);
    $badge->refresh();
    $new = $tokens->tokenFor($badge);

    expect($new)->not->toBe($old);
    // Both the new token and the prior (overlap grace) token verify.
    $this->getJson('/v/'.$new.'.json')->assertOk();
    $this->getJson('/v/'.$old.'.json')->assertOk();
    $this->travelBack();
});
