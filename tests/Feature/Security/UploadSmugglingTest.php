<?php

use App\Modules\Core\Services\UploadService;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/../b3_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 7 (SECURITY.md 10, SEC-P2-13).
 *
 * The upload pipeline rejects a disallowed MIME/extension and a scope mismatch.
 * The upload_token is bound to the issuing user + scope, single-use, 15-min
 * expiry; a consuming mutation rejects a token issued for a different scope.
 */

beforeEach(function () {
    $this->estate = b3_estate();
    $this->unit = b3_unit($this->estate, 'UP1');
    $this->resident = b3_member($this->estate, 'resident', $this->unit);
    b3_bind_tenant($this->estate);
});

it('rejects an unknown upload scope (422 scope)', function () {
    $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/uploads', [
            'scope' => 'totally_unknown_scope', 'filename' => 'x.jpg', 'mime' => 'image/jpeg', 'size' => 1000,
        ], b3_headers($this->estate))
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonPath('error.fields.scope.0', fn ($m) => is_string($m));
});

it('rejects a disallowed MIME for the scope (executable disguised as avatar)', function () {
    // avatar allows image/* only. A PHP/HTML payload must be rejected.
    $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/uploads', [
            'scope' => 'avatar', 'filename' => 'shell.php', 'mime' => 'application/x-php', 'size' => 1000,
        ], b3_headers($this->estate))
        ->assertStatus(422)
        ->assertJsonPath('error.fields.mime.0', fn ($m) => is_string($m));

    $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/uploads', [
            'scope' => 'avatar', 'filename' => 'page.html', 'mime' => 'text/html', 'size' => 1000,
        ], b3_headers($this->estate))
        ->assertStatus(422);
});

it('rejects a document scope with a non-PDF mime', function () {
    $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/uploads', [
            'scope' => 'document', 'filename' => 'x.exe', 'mime' => 'application/octet-stream', 'size' => 1000,
        ], b3_headers($this->estate))
        ->assertStatus(422);
});

it('rejects an oversize file for the scope (422 size)', function () {
    // avatar cap is 8MB. Claim 50MB.
    $this->withToken(b3_token($this->resident))
        ->postJson('/api/v1/uploads', [
            'scope' => 'avatar', 'filename' => 'huge.jpg', 'mime' => 'image/jpeg', 'size' => 50_000_000,
        ], b3_headers($this->estate))
        ->assertStatus(422)
        ->assertJsonPath('error.fields.size.0', fn ($m) => is_string($m));
});

it('issues a scoped token and rejects consuming it under a different scope', function () {
    $service = app(UploadService::class);

    $issued = $service->issue($this->resident, 'avatar', 'me.jpg', 'image/jpeg', 500_000);
    $token = $issued['upload_token'];

    // Consuming for the SAME scope succeeds.
    $ok = $service->consume($this->resident, $token, 'avatar');
    expect($ok->scope)->toBe('avatar');

    // A fresh token consumed under a MISMATCHED scope is rejected (polyglot /
    // scope-confusion defense).
    $issued2 = $service->issue($this->resident, 'avatar', 'me2.jpg', 'image/jpeg', 500_000);
    expect(fn () => $service->consume($this->resident, $issued2['upload_token'], 'inspection'))
        ->toThrow(ValidationException::class);
});

it('a token is bound to the issuing user (another user cannot consume it)', function () {
    $service = app(UploadService::class);
    $other = b3_member($this->estate, 'resident', b3_unit($this->estate, 'UP2'));

    $issued = $service->issue($this->resident, 'avatar', 'me.jpg', 'image/jpeg', 500_000);

    expect(fn () => $service->consume($other, $issued['upload_token'], 'avatar'))
        ->toThrow(ValidationException::class);
});
