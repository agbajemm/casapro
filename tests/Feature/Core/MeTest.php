<?php

use App\Modules\Core\Models\Notification;

it('returns the current user profile with hq and totp flags', function () {
    $user = makeUser('Ada');

    $this->withHeaders(bearer($user))->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.is_hq_admin', false)
        ->assertJsonPath('data.totp_enabled', false);
});

it('lists notifications with an unread count and marks one read', function () {
    $user = makeUser('Ada');
    $n = Notification::create([
        'user_id' => $user->id, 'category' => 'access', 'title' => 'Gate code used', 'created_at' => now(),
    ]);

    $this->withHeaders(bearer($user))->getJson('/api/v1/me/notifications')
        ->assertOk()->assertJsonPath('meta.unread_count', 1);

    $this->withHeaders(bearer($user))->postJson("/api/v1/me/notifications/{$n->id}/read")->assertOk();

    $this->withHeaders(bearer($user))->getJson('/api/v1/me/notifications/unread-count')
        ->assertJsonPath('data.unread_count', 0);
});

it('abuse: cannot mark another user notification as read', function () {
    $owner = makeUser('Owner');
    $attacker = makeUser('Mallory');
    $n = Notification::create(['user_id' => $owner->id, 'category' => 'money', 'title' => 'Invoice', 'created_at' => now()]);

    $this->withHeaders(bearer($attacker))->postJson("/api/v1/me/notifications/{$n->id}/read")
        ->assertStatus(403);
});

it('reads and updates notification preferences', function () {
    $user = makeUser('Ada');

    $this->withHeaders(bearer($user))->getJson('/api/v1/me/notification-preferences')
        ->assertOk()->assertJsonPath('data.channels.in_app', true);

    $this->withHeaders(bearer($user))->putJson('/api/v1/me/notification-preferences', [
        'channels' => ['push' => true],
    ])->assertOk()->assertJsonPath('data.channels.push', true);
});

it('lists sessions and revokes another one', function () {
    $user = makeUser('Ada');
    $keep = bearer($user);
    $other = $user->createToken('iPad', ['*']);

    $this->withHeaders($keep)->getJson('/api/v1/me/sessions')->assertOk()->assertJsonCount(2, 'data');

    $this->withHeaders($keep)->deleteJson("/api/v1/me/sessions/{$other->accessToken->id}")
        ->assertOk()->assertJsonPath('data.revoked', 1);
});
