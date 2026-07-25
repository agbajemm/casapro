<?php

use App\Modules\Core\Models\UserTwoFactor;
use App\Modules\Core\Services\TotpService;

it('redirects a guest from a console route to /login', function () {
    $this->get('/hq')->assertRedirect('/login');
    $this->get('/home')->assertRedirect('/login');
});

it('renders the login page for a guest', function () {
    $this->get('/login')->assertOk();
});

it('logs an hq admin in over the web session and reaches the HQ console', function () {
    $hq = makeHqAdmin();

    $this->post('/login', ['email' => $hq->email, 'password' => 'CorrectHorse!9'])
        ->assertRedirect('/hq');

    $this->assertAuthenticatedAs($hq);

    // The HQ console is now reachable in the browser session.
    $this->actingAs($hq)->get('/hq')->assertOk();
});

it('redirects a staff member to their estate console after login', function () {
    $estate = makeEstate();
    $manager = memberOf($estate, 'estate_manager');

    $this->post('/login', ['email' => $manager->email, 'password' => 'CorrectHorse!9'])
        ->assertRedirect("/e/{$estate->slug}/console");

    $this->assertAuthenticatedAs($manager);
});

it('redirects a resident to /home after login', function () {
    $estate = makeEstate();
    $resident = memberOf($estate, 'resident');

    $this->post('/login', ['email' => $resident->email, 'password' => 'CorrectHorse!9'])
        ->assertRedirect('/home');
});

it('abuse: rejects a wrong password with a uniform error and locks out after five tries', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-wrong-1'])
            ->assertSessionHasErrors('email');
    }

    // Even the correct password is now refused while locked out.
    $this->post('/login', ['email' => $user->email, 'password' => 'CorrectHorse!9'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('sends a 2FA-enrolled user to the challenge instead of logging in', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');
    UserTwoFactor::create([
        'user_id' => $user->id,
        'secret' => app(TotpService::class)->generateSecret(),
        'confirmed_at' => now(),
    ]);

    $this->post('/login', ['email' => $user->email, 'password' => 'CorrectHorse!9'])
        ->assertRedirect('/login/challenge');

    // Not authenticated until the code is verified.
    $this->assertGuest();
});

it('completes the web session login after a valid 2FA code', function () {
    $user = makeUser('Ada', 'CorrectHorse!9');
    $secret = app(TotpService::class)->generateSecret();
    UserTwoFactor::create(['user_id' => $user->id, 'secret' => $secret, 'confirmed_at' => now()]);

    // Stage the pending 2FA state via the password step.
    $this->post('/login', ['email' => $user->email, 'password' => 'CorrectHorse!9'])->assertRedirect('/login/challenge');

    $this->post('/login/challenge', ['code' => app(TotpService::class)->currentCode($secret)])
        ->assertRedirect('/home');

    $this->assertAuthenticatedAs($user->fresh());
});

it('logs out and ends the session', function () {
    $user = makeUser('Ada');

    $this->actingAs($user)->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
});
