<?php

use App\Modules\Identity\Models\Invitation;
use Illuminate\Support\Str;

function invHeaders($user, $estate): array
{
    return array_merge(bearer($user), ['X-Estate-Id' => (string) $estate->id]);
}

it('creates an invitation and returns a join link but never re-exposes the token', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');

    $create = $this->withHeaders(invHeaders($manager, $estate))->postJson('/api/v1/invitations', [
        'email' => 'newtenant@example.com', 'name' => 'Tunde Bello', 'role' => 'tenant',
    ])->assertCreated();

    expect($create->json('data.link'))->toContain('token=inv_');

    // A later list never carries the raw token or its hash.
    $list = $this->withHeaders(invHeaders($manager, $estate))->getJson('/api/v1/invitations')->assertOk();
    expect($list->json('data.0'))->not->toHaveKey('token_hash')->and($list->json('data.0'))->not->toHaveKey('link');
});

it('revoke invalidates the token so it cannot be used', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');
    bindTenant($estate);

    $raw = 'inv_'.Str::random(40);
    $invitation = Invitation::create([
        'email' => 'x@t.dev', 'role' => 'tenant', 'token_hash' => hash('sha256', $raw), 'expires_at' => now()->addDay(),
    ]);

    $this->withHeaders(invHeaders($manager, $estate))->postJson("/api/v1/invitations/{$invitation->id}/revoke")->assertOk();

    $this->postJson('/api/v1/auth/register-invite', ['token' => $raw, 'name' => 'X', 'password' => 'CorrectHorse!9'])
        ->assertStatus(422);
});

it('abuse: a resident cannot create an invitation', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');

    $this->withHeaders(invHeaders($resident, $estate))->postJson('/api/v1/invitations', [
        'email' => 'y@t.dev', 'role' => 'tenant',
    ])->assertStatus(403);
});
