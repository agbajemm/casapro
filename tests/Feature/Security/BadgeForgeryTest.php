<?php

use App\Modules\Badge\Services\BadgeService;

require_once __DIR__.'/../b3_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 5 (SECURITY.md 6.6, 5).
 *
 * The public badge verify endpoint GET /v/{token} is the estate's trust anchor at
 * the gate. A forged or expired token must return a uniform 404 INVALID leaking
 * nothing, and a token must die instantly on occupancy close. Tokens are
 * HMAC-signed off a per-badge encrypted seed; the plaintext token is never stored.
 */

beforeEach(function () {
    $this->estate = b3_estate();
    $this->unit = b3_unit($this->estate, '14B');
    $this->resident = b3_member($this->estate, 'resident', $this->unit);
    b3_bind_tenant($this->estate);
});

it('a garbage token returns 404 INVALID with no PII (forgery)', function () {
    $this->getJson('/v/bdg_deadbeefdeadbeefdeadbeef.json')
        ->assertStatus(404)
        ->assertJsonPath('data.status', 'INVALID')
        ->assertJsonMissingPath('data.first_name')
        ->assertJsonMissingPath('data.estate');
});

it('a token with a well-formed shape but no derivable signature is 404 INVALID', function () {
    // Forge a token of the correct prefix + 40 hex chars; it derives from no seed.
    $this->getJson('/v/bdg_'.str_repeat('a', 40).'.json')
        ->assertStatus(404)
        ->assertJsonPath('data.status', 'INVALID');

    // A wrong prefix is also rejected.
    $this->getJson('/v/xxx_'.str_repeat('a', 40).'.json')
        ->assertStatus(404)
        ->assertJsonPath('data.status', 'INVALID');
});

it('a real token flipped by one character no longer verifies (HMAC integrity)', function () {
    $token = $this->withToken(b3_token($this->resident))->getJson('/api/v1/me/badge')->json('data.token');
    $this->getJson('/v/'.$token.'.json')->assertOk();

    // Flip the last character of the signature. hash_equals must reject it.
    $forged = substr($token, 0, -1).($token[strlen($token) - 1] === 'a' ? 'b' : 'a');
    $this->getJson('/v/'.$forged.'.json')
        ->assertStatus(404)
        ->assertJsonPath('data.status', 'INVALID');
});

it('a token dies instantly on occupancy close (revocation sweep)', function () {
    $token = $this->withToken(b3_token($this->resident))->getJson('/api/v1/me/badge')->json('data.token');
    $this->getJson('/v/'.$token.'.json')->assertOk();

    $occupancy = b3_occupancy($this->estate, $this->unit, $this->resident);
    app(BadgeService::class)->revokeForOccupancy($occupancy->id);

    // The seed is nulled, so the previously valid token 404s immediately.
    $this->getJson('/v/'.$token.'.json')
        ->assertStatus(404)
        ->assertJsonPath('data.status', 'INVALID');
});

it('the public subset never exposes surname, unit, role, phone, or email', function () {
    $token = $this->withToken(b3_token($this->resident))->getJson('/api/v1/me/badge')->json('data.token');

    $data = $this->getJson('/v/'.$token.'.json')->assertOk()->json('data');

    expect($data)->toHaveKey('first_name')
        ->and($data)->not->toHaveKeys(['name', 'surname', 'unit', 'role', 'phone', 'email', 'user_id']);
});
