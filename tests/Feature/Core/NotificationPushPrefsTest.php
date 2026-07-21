<?php

it('surfaces preview_level and the per-category push keys on GET preferences', function () {
    $user = makeUser('Ada');

    $res = $this->withHeaders(bearer($user))->getJson('/api/v1/me/notification-preferences')
        ->assertOk()
        ->assertJsonPath('data.preview_level', 'sender');

    // Every push category exposes a push key (default on).
    foreach (['access', 'money', 'community', 'operations', 'stay', 'announcements'] as $category) {
        expect($res->json("data.categories.$category.push"))->not->toBeNull();
    }
});

it('updates preview_level and a per-category push toggle', function () {
    $user = makeUser('Ada');

    $this->withHeaders(bearer($user))->putJson('/api/v1/me/notification-preferences', [
        'preview_level' => 'generic',
        'categories' => ['stay' => ['push' => false]],
    ])->assertOk()
        ->assertJsonPath('data.preview_level', 'generic')
        ->assertJsonPath('data.categories.stay.push', false);
});

it('abuse: rejects an invalid preview_level', function () {
    $user = makeUser('Ada');

    $this->withHeaders(bearer($user))->putJson('/api/v1/me/notification-preferences', [
        'preview_level' => 'everything',
    ])->assertStatus(422);
});
