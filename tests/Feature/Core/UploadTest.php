<?php

use App\Modules\Core\Services\UploadService;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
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

it('accepts the message scope with per-mime caps: image 8MB, pdf 20MB, mp4 25MB', function () {
    $user = makeUser('Ada');
    $headers = bearer($user);

    // Each type within its cap issues a token whose max_bytes reflects that cap.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'message', 'filename' => 'p.jpg', 'mime' => 'image/jpeg', 'size' => 8_000_000])
        ->assertCreated()->assertJsonPath('data.max_bytes', 8_388_608);
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'message', 'filename' => 'd.pdf', 'mime' => 'application/pdf', 'size' => 20_000_000])
        ->assertCreated()->assertJsonPath('data.max_bytes', 20_971_520);
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'message', 'filename' => 'v.mp4', 'mime' => 'video/mp4', 'size' => 25_000_000])
        ->assertCreated()->assertJsonPath('data.max_bytes', 26_214_400);
});

it('abuse: message scope enforces per-mime caps and rejects disallowed types', function () {
    $user = makeUser('Ada');
    $headers = bearer($user);

    // A 9MB image exceeds the image cap even though it is under the 25MB ceiling.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'message', 'filename' => 'big.jpg', 'mime' => 'image/jpeg', 'size' => 9_000_000])
        ->assertStatus(422);
    // A 21MB PDF exceeds the PDF cap.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'message', 'filename' => 'big.pdf', 'mime' => 'application/pdf', 'size' => 21_000_000])
        ->assertStatus(422);
    // A disallowed mime is rejected.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'message', 'filename' => 'x.zip', 'mime' => 'application/zip', 'size' => 1000])
        ->assertStatus(422);
});

it('accepts the shortlet identity and evidence scopes at the image cap', function () {
    $user = makeUser('Ada');
    $headers = bearer($user);

    foreach (['stayer_id', 'selfie', 'deposit_evidence', 'snapshot'] as $scope) {
        $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => $scope, 'filename' => 'id.jpg', 'mime' => 'image/jpeg', 'size' => 2_000_000])
            ->assertCreated()->assertJsonPath('data.max_bytes', 8_388_608);
        // Over the image cap is rejected.
        $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => $scope, 'filename' => 'id.jpg', 'mime' => 'image/jpeg', 'size' => 9_000_000])
            ->assertStatus(422);
    }
});

it('a restricted stayer token may upload only for stayer_id and selfie', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $unit = Unit::create(['label' => 'B-7']);
    $stayer = memberOf($estate, 'stayer');
    $occupancy = UnitOccupancy::create([
        'unit_id' => $unit->id, 'user_id' => $stayer->id, 'role' => 'shortlet_guest', 'starts_at' => now(), 'status' => 'active',
    ]);
    $token = $stayer->createToken('stayer', ['stay:'.$occupancy->id, 'me:badge', 'me:wifi'])->plainTextToken;
    $headers = ['Authorization' => 'Bearer '.$token];

    // Allowed identity-capture scopes.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'stayer_id', 'filename' => 'id.jpg', 'mime' => 'image/jpeg', 'size' => 1_000_000])->assertCreated();
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'selfie', 'filename' => 's.jpg', 'mime' => 'image/jpeg', 'size' => 1_000_000])->assertCreated();

    // Any full-token scope (message, avatar) is rejected at the ability layer.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'message', 'filename' => 'm.jpg', 'mime' => 'image/jpeg', 'size' => 1_000_000])->assertStatus(403);
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'avatar', 'filename' => 'a.jpg', 'mime' => 'image/jpeg', 'size' => 1_000_000])->assertStatus(403);
});

it('lets gate/estate staff upload a delivery_parcel (Parcel Snap) but rejects a stayer token', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $guard = memberOf($estate, 'security');
    $headers = bearer($guard);

    // Guard photo at the image cap.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'delivery_parcel', 'filename' => 'parcel.jpg', 'mime' => 'image/jpeg', 'size' => 2_000_000])
        ->assertCreated()->assertJsonPath('data.max_bytes', 8_388_608);
    // Waybill PDF up to 10MB.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'delivery_parcel', 'filename' => 'waybill.pdf', 'mime' => 'application/pdf', 'size' => 10_000_000])
        ->assertCreated()->assertJsonPath('data.max_bytes', 10_485_760);
    // An 11MB waybill exceeds the PDF cap.
    $this->withHeaders($headers)->postJson('/api/v1/uploads', ['scope' => 'delivery_parcel', 'filename' => 'big.pdf', 'mime' => 'application/pdf', 'size' => 11_000_000])
        ->assertStatus(422);

    // Full-token only: a restricted stayer token cannot reach the parcel scope.
    $unit = \App\Modules\Identity\Models\Unit::create(['label' => 'B-7']);
    $stayer = memberOf($estate, 'stayer');
    $occupancy = \App\Modules\Identity\Models\UnitOccupancy::create([
        'unit_id' => $unit->id, 'user_id' => $stayer->id, 'role' => 'shortlet_guest', 'starts_at' => now(), 'status' => 'active',
    ]);
    app('auth')->forgetGuards();
    $stayerToken = $stayer->createToken('stayer', ['stay:'.$occupancy->id, 'me:badge', 'me:wifi'])->plainTextToken;
    $this->withHeaders(['Authorization' => 'Bearer '.$stayerToken])
        ->postJson('/api/v1/uploads', ['scope' => 'delivery_parcel', 'filename' => 'p.jpg', 'mime' => 'image/jpeg', 'size' => 1_000_000])
        ->assertStatus(403);
});

it('a full login token may upload for the message scope', function () {
    $estate = makeEstate();
    $user = memberOf($estate, 'resident');

    $this->withHeaders(bearer($user))->postJson('/api/v1/uploads', ['scope' => 'message', 'filename' => 'm.jpg', 'mime' => 'image/jpeg', 'size' => 1_000_000])
        ->assertCreated();
});
