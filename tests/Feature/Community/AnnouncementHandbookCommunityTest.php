<?php

use App\Modules\Community\Models\Announcement;
use App\Modules\Community\Models\HandbookPage;

require_once __DIR__.'/../b2_helpers.php';

/*
 * M7 Community: announcements feed and estate handbook (community.md, item 15).
 */

beforeEach(function () {
    $this->estate = b2_estate('community-feed-estate');
    $this->unit = b2_unit($this->estate, 'U1');
    b2_bind_tenant($this->estate);
});

it('Community posts an announcement (manager) and members read the feed', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/announcements', ['data' => [
            'title' => 'Gym reopens Monday', 'body' => '<p>See you there.</p>', 'pinned' => true,
        ]], b2_headers($this->estate))
        ->assertCreated()
        ->assertJsonPath('data.pinned', true);

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/announcements', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('Community neutralizes an XSS payload in an announcement body', function () {
    $manager = b2_member($this->estate, 'estate_manager');

    $this->withToken(b2_token($manager))
        ->postJson('/api/v1/announcements', ['data' => [
            'title' => 'Notice', 'body' => '<script>alert(1)</script><p>Body</p>',
        ]], b2_headers($this->estate))
        ->assertCreated();

    $stored = Announcement::query()->first()->body;
    expect($stored)->not->toContain('<script>')->and($stored)->toContain('Body');
});

it('Community denies a resident posting an announcement (403)', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->postJson('/api/v1/announcements', ['data' => ['title' => 'Nope']], b2_headers($this->estate))
        ->assertForbidden();
});

it('Community edits a handbook page (manager) and sanitizes it; a member reads it', function () {
    $manager = b2_member($this->estate, 'estate_manager');
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($manager))
        ->putJson('/api/v1/handbook/house-rules', ['data' => [
            'title' => 'House Rules', 'body' => '<script>x()</script><p>No noise after 10pm.</p>',
        ]], b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.slug', 'house-rules');

    expect(HandbookPage::query()->first()->body)->not->toContain('<script>');

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/handbook/house-rules', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.title', 'House Rules');
});

it('Community denies a resident editing the handbook (403)', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->putJson('/api/v1/handbook/house-rules', ['data' => ['title' => 'X']], b2_headers($this->estate))
        ->assertForbidden();
});
