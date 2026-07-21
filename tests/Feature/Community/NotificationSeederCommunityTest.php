<?php

use App\Modules\Core\Models\Notification;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M7 Community: notification center (community.md, item 19).
 */

beforeEach(function () {
    $this->estate = b2_estate('community-notif-estate');
    $this->unit = b2_unit($this->estate, 'U1');
    b2_bind_tenant($this->estate);
});

it('Community lists the caller own notifications and marks them read', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);
    $other = b2_member($this->estate, 'resident', b2_unit($this->estate, 'U2'));

    Notification::create(['user_id' => $resident->id, 'estate_id' => $this->estate->id, 'category' => 'community', 'title' => 'Mine']);
    Notification::create(['user_id' => $other->id, 'estate_id' => $this->estate->id, 'category' => 'community', 'title' => 'Theirs']);

    // The caller sees only their own row (no cross-user leak).
    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/notifications', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.title', 'Mine');

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/notifications/read', ['data' => ['all' => true]], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.marked', 1);

    expect(Notification::query()->where('user_id', $resident->id)->whereNull('read_at')->count())->toBe(0);
});

it('Community delivers an announcement notification to members', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/announcements', ['data' => ['title' => 'Water off', 'body' => '<p>Saturday</p>']], b2_headers($this->estate))
        ->assertCreated();

    // The resident (not the poster) receives an in-app notification.
    expect(Notification::query()->where('user_id', $resident->id)->count())->toBeGreaterThan(0);
});
