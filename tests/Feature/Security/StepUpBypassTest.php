<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\Refund;

require_once __DIR__.'/../b2_helpers.php';
require_once __DIR__.'/../b3_helpers.php';
require_once __DIR__.'/../b5_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 6 (SECURITY.md 3, 6.4).
 *
 * Step-up-gated actions must 403 without a fresh server-side step-up window; the
 * window is stored on the token (stepped_up_until), never client-asserted. An
 * impersonation token is denied the step-up actions regardless of any armed
 * window (SEC-P2-02). Stayer ability-scoped tokens 403 outside their abilities
 * (SEC-P2-05).
 */

// ---------------------------------------------------------------------------
// Step-up gate on money movement (refund).
// ---------------------------------------------------------------------------

it('refund is 403 without a fresh step-up window, 201 with one', function () {
    $estate = b2_estate();
    $unit = b2_unit($estate);
    $accountant = b2_member($estate, 'accountant');
    b2_bind_tenant($estate);
    $invoice = Invoice::create(['estate_id' => $estate->id, 'unit_id' => $unit->id, 'status' => 'paid', 'amount' => 10_000_000, 'balance' => 0, 'due_at' => now()]);
    $payment = Payment::create([
        'estate_id' => $estate->id, 'unit_id' => $unit->id, 'invoice_id' => $invoice->id,
        'reference' => 'cp_stepup', 'provider' => 'fake', 'provider_reference' => 'FP-1',
        'channel' => 'card', 'amount' => 10_000_000, 'status' => 'success', 'paid_at' => now(),
    ]);

    $this->withToken(b2_token($accountant, steppedUp: false))
        ->postJson("/api/v1/payments/{$payment->id}/refund", ['amount' => 1_000_000], b2_headers($estate, 'su-refund-1'))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');

    expect(Refund::count())->toBe(0);

    $this->withToken(b2_token($accountant, steppedUp: true))
        ->postJson("/api/v1/payments/{$payment->id}/refund", ['amount' => 1_000_000, 'reason' => 'x'], b2_headers($estate, 'su-refund-2'))
        ->assertCreated();
});

// ---------------------------------------------------------------------------
// The window cannot be forged from the client; it lives on the token row.
// ---------------------------------------------------------------------------

it('a client cannot self-assert step-up via a header or body field', function () {
    $estate = b2_estate();
    $unit = b2_unit($estate);
    $accountant = b2_member($estate, 'accountant');
    b2_bind_tenant($estate);
    $invoice = Invoice::create(['estate_id' => $estate->id, 'unit_id' => $unit->id, 'status' => 'paid', 'amount' => 5_000_000, 'balance' => 0, 'due_at' => now()]);
    $payment = Payment::create([
        'estate_id' => $estate->id, 'unit_id' => $unit->id, 'invoice_id' => $invoice->id,
        'reference' => 'cp_forge', 'provider' => 'fake', 'provider_reference' => 'FP-2',
        'channel' => 'card', 'amount' => 5_000_000, 'status' => 'success', 'paid_at' => now(),
    ]);

    $headers = array_merge(b2_headers($estate, 'su-forge-1'), [
        'X-Stepped-Up' => '1', 'X-Step-Up' => 'true',
    ]);

    $this->withToken(b2_token($accountant, steppedUp: false))
        ->postJson("/api/v1/payments/{$payment->id}/refund", ['amount' => 1000, 'stepped_up' => true, 'step_up' => 'passed'], $headers)
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');
});

// ---------------------------------------------------------------------------
// Cross-unit wifi reveal requires step-up (in-controller check).
// ---------------------------------------------------------------------------

it('cross-unit wifi reveal is 403 without step-up (SECURITY.md 3)', function () {
    $estate = b3_estate();
    $unit = b3_unit($estate, 'W1');
    $manager = b3_member($estate, 'estate_manager');
    b3_bind_tenant($estate);

    // Estate-wide network so the caller is not the "own unit" owner: reveal needs step-up.
    $network = \App\Modules\Wifi\Models\WifiNetwork::withoutEstateScope()->create([
        'estate_id' => $estate->id, 'scope' => 'estate', 'scope_id' => null,
        'ssid' => 'CasaGuest', 'security_type' => 'WPA2', 'sharing_rule' => 'none',
    ]);
    $cred = \App\Modules\Wifi\Models\WifiCredential::withoutEstateScope()->create([
        'estate_id' => $estate->id, 'network_id' => $network->id, 'version' => 1,
        'password' => 'S3cretWifiPass', 'status' => 'active',
    ]);

    $this->withToken(b3_token($manager, steppedUp: false))
        ->postJson("/api/v1/wifi-credentials/{$cred->id}/reveal", [], b3_headers($estate))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');

    $this->withToken(b3_token($manager, steppedUp: true))
        ->postJson("/api/v1/wifi-credentials/{$cred->id}/reveal", [], b3_headers($estate))
        ->assertOk();
});

// ---------------------------------------------------------------------------
// Impersonation token is denied step-up actions regardless of window (SEC-P2-02).
// ---------------------------------------------------------------------------

it('an impersonation token is denied step-up even with an armed window', function () {
    $estate = b2_estate();
    $unit = b2_unit($estate);
    $accountant = b2_member($estate, 'accountant');
    b2_bind_tenant($estate);
    $invoice = Invoice::create(['estate_id' => $estate->id, 'unit_id' => $unit->id, 'status' => 'paid', 'amount' => 4_000_000, 'balance' => 0, 'due_at' => now()]);
    $payment = Payment::create([
        'estate_id' => $estate->id, 'unit_id' => $unit->id, 'invoice_id' => $invoice->id,
        'reference' => 'cp_imp', 'provider' => 'fake', 'provider_reference' => 'FP-3',
        'channel' => 'card', 'amount' => 4_000_000, 'status' => 'success', 'paid_at' => now(),
    ]);

    // Mint a token, arm the window AND mark it as impersonation. RequireStepUp
    // must still deny (denied_under_impersonation), never letting an impersonator
    // move money as the target.
    app('auth')->forgetGuards();
    $new = $accountant->createToken('imp-test', ['*']);
    $new->accessToken->forceFill([
        'stepped_up_until' => now()->addMinutes(5),
        'impersonated_by' => 999,
    ])->save();

    $this->withToken($new->plainTextToken)
        ->postJson("/api/v1/payments/{$payment->id}/refund", ['amount' => 1000, 'reason' => 'x'], b2_headers($estate, 'su-imp-1'))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'denied_under_impersonation');

    expect(Refund::count())->toBe(0);
});

// ---------------------------------------------------------------------------
// Stayer ability-scoped token is confined (SEC-P2-05, SECURITY.md 6.4).
// ---------------------------------------------------------------------------

function secStayerContext(): array
{
    $estate = b2_estate();
    $unit = b2_unit($estate);
    b2_bind_tenant($estate);

    $stayer = \App\Models\User::create(['name' => 'Stayer', 'email' => 'stay-'.uniqid().'@t.test', 'password' => 'secretpass123']);
    $estate->members()->attach($stayer->id, ['role' => 'stayer', 'status' => 'active']);
    $occ = \App\Modules\Identity\Models\UnitOccupancy::withoutEstateScope()->create([
        'estate_id' => $estate->id, 'unit_id' => $unit->id, 'user_id' => $stayer->id,
        'role' => 'shortlet_guest', 'status' => 'active', 'starts_at' => now()->subDay(),
    ]);

    return [b5_stayer_token($stayer, $occ->id), b2_headers($estate)];
}

// SEC-P2-05 (S1, RESOLVED-BY-CONTRACT): a stayer OTP token must 403 at the
// ability layer on every resident surface it is not scoped for, independent of
// Policy detail. One test per surface so the report names exactly which leak.

it('stayer token 403s on POST /access-codes', function () {
    [$token, $headers] = secStayerContext();
    expect($this->withToken($token)->postJson('/api/v1/access-codes', [], $headers)->status())->toBe(403);
});

it('stayer token 403s on GET /documents', function () {
    [$token, $headers] = secStayerContext();
    expect($this->withToken($token)->getJson('/api/v1/documents', $headers)->status())->toBe(403);
});

it('stayer token 403s on GET /me/invoices (SEC-P2-05)', function () {
    [$token, $headers] = secStayerContext();
    expect($this->withToken($token)->getJson('/api/v1/me/invoices', $headers)->status())->toBe(403);
});

it('stayer token 403s on POST /ai/conversations (SEC-P2-05)', function () {
    [$token, $headers] = secStayerContext();
    expect($this->withToken($token)->postJson('/api/v1/ai/conversations', [], $headers)->status())->toBe(403);
});
