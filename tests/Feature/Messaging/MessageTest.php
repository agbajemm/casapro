<?php

use App\Modules\Core\Models\AuditLog;
use App\Modules\Messaging\Models\Message;
use App\Modules\Messaging\Models\MessageMention;

require_once __DIR__.'/MessagingHelpers.php';

it('posts a message and returns the resource with meta', function () {
    $w = msg_world();

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => ['body' => 'Water is back on the B line']])
        ->assertCreated()
        ->assertJsonPath('data.body', 'Water is back on the B line')
        ->assertJsonPath('meta.idempotent_replay', false);

    expect(Message::where('channel_id', $w['general']->id)->count())->toBe(1);
});

it('is idempotent on the Idempotency-Key (optimistic send reconciliation)', function () {
    $w = msg_world();
    $headers = msg_headers($w['alice'], $w['estate'], ['Idempotency-Key' => 'key-abc-123']);

    $first = $this->withHeaders($headers)
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => ['body' => 'only once']])
        ->assertCreated()->json('data.id');

    $replay = $this->withHeaders($headers)
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => ['body' => 'only once']])
        ->assertOk()
        ->assertJsonPath('meta.idempotent_replay', true)
        ->json('data.id');

    expect($replay)->toBe($first);
    expect(Message::where('channel_id', $w['general']->id)->count())->toBe(1);
});

it('validates mentions against co-members and drops non-co-members', function () {
    $w = msg_world();
    // bob is a co-member; outsider is an estate member but NOT a channel member.
    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => [
            'body' => 'ping @['.$w['bob']->id.'] and @['.$w['outsider']->id.']',
            'mentions' => [['user_id' => $w['bob']->id], ['user_id' => $w['outsider']->id]],
        ]])
        ->assertCreated()
        ->assertJsonPath('meta.dropped_mentions', [$w['outsider']->id]);

    $msg = Message::latest('id')->first();
    expect(MessageMention::where('message_id', $msg->id)->where('mentioned_user_id', $w['bob']->id)->exists())->toBeTrue();
    expect(MessageMention::where('message_id', $msg->id)->where('mentioned_user_id', $w['outsider']->id)->exists())->toBeFalse();
});

it('403s @everyone from a non-admin and audits an admin fire', function () {
    $w = msg_world();

    // Non-admin resident is blocked.
    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => ['body' => 'listen up', 'everyone' => true]])
        ->assertStatus(403);

    // Channel admin (manager) is allowed and the fire is audited. Reset the
    // Sanctum guard so the request re-resolves as the manager, not the cached
    // caller from the previous request in this same test.
    $this->app['auth']->forgetGuards();
    $this->withHeaders(msg_headers($w['admin'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => ['body' => 'estate notice', 'everyone' => true]])
        ->assertCreated();

    expect(AuditLog::where('action', 'messaging.everyone.fired')->count())->toBe(1);
});

it('enforces the 15-minute edit window server-side', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'typo here');

    // Within the window: edit succeeds and sets edited_at.
    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->patchJson("/api/v1/messages/{$msg->id}", ['data' => ['body' => 'fixed']])
        ->assertOk()
        ->assertJsonPath('data.edited_at', fn ($v) => $v !== null);

    // Push it outside the window.
    Message::where('id', $msg->id)->update(['created_at' => now()->subMinutes(20)]);

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->patchJson("/api/v1/messages/{$msg->id}", ['data' => ['body' => 'too late']])
        ->assertStatus(409)
        ->assertJsonPath('error.message', 'The 15-minute edit window has closed.');
});

it('soft-deletes for the author as a tombstone and keeps the row', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'delete me');

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->deleteJson("/api/v1/messages/{$msg->id}")
        ->assertOk()
        ->assertJsonPath('data.hard', false);

    $row = Message::find($msg->id);
    expect($row)->not->toBeNull();
    expect($row->deleted_at)->not->toBeNull();
    expect($row->body)->toBeNull();
});

it('lets a channel admin hard-delete with an audited reason', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'policy violation');

    $this->withHeaders(msg_headers($w['admin'], $w['estate']))
        ->deleteJson("/api/v1/messages/{$msg->id}", ['data' => ['hard' => true, 'reason' => 'Harassment, estate policy 4.2']])
        ->assertOk()
        ->assertJsonPath('data.hard', true);

    expect(AuditLog::where('action', 'messaging.message.hard_deleted')->count())->toBe(1);
    expect(Message::find($msg->id)->deleted_at)->not->toBeNull();
});

it('requires a reason for a hard delete', function () {
    $w = msg_world();
    $msg = msg_post($w['general'], $w['alice'], 'x');

    $this->withHeaders(msg_headers($w['admin'], $w['estate']))
        ->deleteJson("/api/v1/messages/{$msg->id}", ['data' => ['hard' => true]])
        ->assertStatus(422);
});

it('throttles a flood via per-channel slow mode', function () {
    $w = msg_world();
    bindTenant($w['estate']);
    $w['general']->update(['slow_mode_seconds' => 30]);

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => ['body' => 'first']])
        ->assertCreated();

    $this->withHeaders(msg_headers($w['alice'], $w['estate']))
        ->postJson("/api/v1/channels/{$w['general']->id}/messages", ['data' => ['body' => 'flood']])
        ->assertStatus(429);
});
