<?php

use App\Modules\Identity\Models\Invitation;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Support\Str;

it('logs in with a correct password and returns a token', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'CorrectHorse!9',
        'device_name' => 'Pixel 8',
    ])->assertOk()->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'totp_required']]]);
});

it('rejects a wrong password and an unknown email with the same uniform 401', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');

    $wrong = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email, 'password' => 'nope-nope-nope', 'device_name' => 'D',
    ]);
    $unknown = $this->postJson('/api/v1/auth/login', [
        'email' => 'ghost@nowhere.dev', 'password' => 'nope-nope-nope', 'device_name' => 'D',
    ]);

    $wrong->assertStatus(401);
    $unknown->assertStatus(401);
    // Enumeration resistance: identical body regardless of account presence.
    expect($wrong->json('error.message'))->toBe($unknown->json('error.message'));
});

it('abuse: locks the account out after five consecutive failures', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong-wrong-1', 'device_name' => 'D']);
    }

    // Even the CORRECT password is now refused: the account lockout (401) and the
    // throttle.auth wall (429) both stand between the attacker and the account.
    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email, 'password' => 'CorrectHorse!9', 'device_name' => 'D',
    ]);

    expect($response->status())->toBeIn([401, 429]);
});

it('abuse: rejects a known-breached password on register-invite (422)', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $unit = Unit::create(['label' => 'A1']);
    $occupancy = UnitOccupancy::create(['unit_id' => $unit->id, 'role' => 'tenant', 'starts_at' => now(), 'status' => 'active']);
    $raw = 'inv_'.Str::random(40);
    Invitation::create([
        'occupancy_id' => $occupancy->id, 'unit_id' => $unit->id, 'email' => 'new@t.dev',
        'role' => 'tenant', 'token_hash' => hash('sha256', $raw), 'expires_at' => now()->addDay(),
    ]);

    $this->postJson('/api/v1/auth/register-invite', [
        'token' => $raw, 'name' => 'New Tenant', 'password' => 'password123',
    ])->assertStatus(422)->assertJsonPath('error.fields.password.0', fn ($m) => filled($m));
});

it('completes a valid invitation and issues a token', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $unit = Unit::create(['label' => 'A1']);
    $occupancy = UnitOccupancy::create(['unit_id' => $unit->id, 'role' => 'tenant', 'starts_at' => now(), 'status' => 'active']);
    $raw = 'inv_'.Str::random(40);
    Invitation::create([
        'occupancy_id' => $occupancy->id, 'unit_id' => $unit->id, 'email' => 'new@t.dev',
        'role' => 'tenant', 'token_hash' => hash('sha256', $raw), 'expires_at' => now()->addDay(),
    ]);

    $this->postJson('/api/v1/auth/register-invite', [
        'token' => $raw, 'name' => 'New Tenant', 'password' => 'CorrectHorse!9',
    ])->assertCreated()->assertJsonStructure(['data' => ['token', 'user' => ['id', 'email']]]);

    expect(Invitation::first()->status)->toBe('accepted');
});

it('abuse: a spent invitation token cannot be reused', function () {
    $estate = makeEstate();
    bindTenant($estate);
    $unit = Unit::create(['label' => 'A1']);
    $occupancy = UnitOccupancy::create(['unit_id' => $unit->id, 'role' => 'tenant', 'starts_at' => now(), 'status' => 'active']);
    $raw = 'inv_'.Str::random(40);
    Invitation::create([
        'occupancy_id' => $occupancy->id, 'unit_id' => $unit->id, 'email' => 'new@t.dev',
        'role' => 'tenant', 'token_hash' => hash('sha256', $raw), 'expires_at' => now()->addDay(),
    ]);

    $this->postJson('/api/v1/auth/register-invite', ['token' => $raw, 'name' => 'A', 'password' => 'CorrectHorse!9'])->assertCreated();
    $this->postJson('/api/v1/auth/register-invite', ['token' => $raw, 'name' => 'B', 'password' => 'CorrectHorse!9'])->assertStatus(422);
});
