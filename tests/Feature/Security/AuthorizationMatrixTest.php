<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Payments\Models\Payment;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 2 (SECURITY.md 6.1, PLAYBOOK 8A.2).
 *
 * Authorization matrix over the security-sensitive endpoint classes: money
 * movement (refund), payout account change, role grant, and HQ impersonation.
 * Tokens are stepped-up so the assertion isolates the RBAC boundary from the
 * step-up gate: an unauthorized role is denied EVEN WITH a fresh step-up window.
 * Deny-by-default means the low-privilege roles hit a 403 wall on every one.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    b2_bind_tenant($this->estate);

    $this->invoice = Invoice::create(['estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'status' => 'paid', 'amount' => 8_000_000, 'balance' => 0, 'due_at' => now()]);
    $this->payment = Payment::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'invoice_id' => $this->invoice->id,
        'reference' => 'cp_matrix', 'provider' => 'fake', 'provider_reference' => 'FM-1',
        'channel' => 'card', 'amount' => 8_000_000, 'status' => 'success', 'paid_at' => now(),
    ]);
});

// A stepped-up low-privilege token for a given estate role.
function secRoleToken($estate, string $role): string
{
    return b2_token(b2_member($estate, $role), steppedUp: true);
}

dataset('lowPrivRoles', ['resident', 'security', 'facility']);

// ---------------------------------------------------------------------------
// Money movement: refund. Only accountant / management may refund.
// ---------------------------------------------------------------------------

it('refund is denied to low-privilege roles even when stepped up', function (string $role) {
    $key = 'mtx-refund-'.$role;
    $resp = $this->withToken(secRoleToken($this->estate, $role))
        ->postJson("/api/v1/payments/{$this->payment->id}/refund", ['amount' => 1000, 'reason' => 'x'], b2_headers($this->estate, $key));

    expect($resp->status())->toBe(403)
        // A role wall, not a step-up wall: the window is armed.
        ->and($resp->json('error.fields.step_up') ?? null)->toBeNull();
})->with('lowPrivRoles');

it('refund is authorized for an accountant (matrix positive control)', function () {
    $this->withToken(secRoleToken($this->estate, 'accountant'))
        ->postJson("/api/v1/payments/{$this->payment->id}/refund", ['amount' => 1000, 'reason' => 'x'], b2_headers($this->estate, 'mtx-refund-ok'))
        ->assertCreated();
});

// ---------------------------------------------------------------------------
// Payout account creation (a prime fraud target: redirects money).
// ---------------------------------------------------------------------------

it('payout account creation is denied to low-privilege roles even when stepped up', function (string $role) {
    $resp = $this->withToken(secRoleToken($this->estate, $role))
        ->postJson('/api/v1/payout-accounts', [
            'scope' => 'estate', 'bank_code' => '058', 'account_number' => '0123456789', 'account_name' => 'X',
        ], b2_headers($this->estate, 'mtx-payout-'.$role));

    expect($resp->status())->toBe(403);
})->with('lowPrivRoles');

// ---------------------------------------------------------------------------
// Role grant: only estate_admin may grant; a manager may not, no self-escalate.
// ---------------------------------------------------------------------------

it('role grant is denied to non-admin roles even when stepped up', function (string $role) {
    $target = b2_member($this->estate, 'resident');

    $resp = $this->withToken(secRoleToken($this->estate, $role))
        ->postJson("/api/v1/estates/current/members/{$target->id}/roles", ['role' => 'accountant'], b2_headers($this->estate));

    expect($resp->status())->toBe(403);
})->with(['resident', 'security', 'facility', 'estate_manager', 'accountant']);

// ---------------------------------------------------------------------------
// HQ impersonation: only hq_admin. Every estate role is walled off.
// ---------------------------------------------------------------------------

it('HQ impersonation start is denied to estate roles', function (string $role) {
    $target = b2_member($this->estate, 'resident');

    // No X-Estate-Id needed; the HQ group is NO-TENANT and gated by EnsureHqAdmin.
    $resp = $this->withToken(secRoleToken($this->estate, $role))
        ->postJson('/api/v1/hq/impersonation/start', [
            'estate_id' => $this->estate->id, 'user_id' => $target->id, 'reason' => 'probe',
        ], ['Accept' => 'application/json']);

    expect($resp->status())->toBe(403);
})->with(['resident', 'estate_admin', 'accountant']);
