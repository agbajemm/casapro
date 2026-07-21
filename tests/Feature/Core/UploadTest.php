<?php

use App\Modules\Core\Services\UploadService;
use Illuminate\Validation\ValidationException;

it('issues an upload token for a valid scope', function () {
    $user = makeUser('Ada');

    $this->withHeaders(bearer($user))->postJson('/api/v1/uploads', [
        'scope' => 'avatar', 'filename' => 'me.jpg', 'mime' => 'image/jpeg', 'size' => 428113,
    ])->assertCreated()->assertJsonStructure(['data' => ['upload_token', 'expires_at', 'max_bytes']]);
});

it('abuse: rejects an oversize file and an unknown scope', function () {
    $user = makeUser('Ada');

    $this->withHeaders(bearer($user))->postJson('/api/v1/uploads', [
        'scope' => 'avatar', 'filename' => 'huge.jpg', 'mime' => 'image/jpeg', 'size' => 99_000_000,
    ])->assertStatus(422);

    $this->withHeaders(bearer($user))->postJson('/api/v1/uploads', [
        'scope' => 'not_a_scope', 'filename' => 'x', 'mime' => 'image/jpeg', 'size' => 10,
    ])->assertStatus(422);
});

it('abuse: rejects consuming an avatar token as an inspection token (scope mismatch)', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $user = memberOf($estate, 'resident');
    $uploads = app(UploadService::class);

    $issued = $uploads->issue($user, 'avatar', 'me.jpg', 'image/jpeg', 1000);

    expect(fn () => $uploads->consume($user, $issued['upload_token'], 'inspection'))
        ->toThrow(ValidationException::class);
});
