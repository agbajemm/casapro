<?php

use App\Modules\Billing\Models\PayoutAccount;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Exports and payout accounts are step-up gated (SECURITY.md 3, 5; checklist
 * items 6, 12). Payout account numbers are encrypted at rest and only masked in
 * responses.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    $this->accountant = b2_member($this->estate, 'accountant');
    b2_bind_tenant($this->estate);
});

it('denies a billing export without step-up and allows it with step-up', function () {
    $this->withToken(b2_token($this->accountant, steppedUp: false))
        ->getJson('/api/v1/billing/exports/invoices?format=csv', b2_headers($this->estate))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');

    $this->withToken(b2_token($this->accountant, steppedUp: true))
        ->getJson('/api/v1/billing/exports/invoices?format=csv', b2_headers($this->estate))
        ->assertOk()
        ->assertJsonPath('data.format', 'csv');
});

it('creates a payout account with step-up, masks the number, and encrypts it at rest', function () {
    $resp = $this->withToken(b2_token($this->accountant, steppedUp: true))
        ->postJson('/api/v1/payout-accounts', [
            'scope' => 'unit', 'unit_id' => $this->unit->id, 'bank_code' => '058',
            'account_name' => 'A Obi', 'account_number' => '0123456789',
        ], b2_headers($this->estate, 'payout-key-1'))
        ->assertCreated()
        ->assertJsonPath('data.account_number_mask', '******6789');

    // Never returns the raw number.
    expect($resp->json('data'))->not->toHaveKey('account_number');

    // Stored ciphertext is not the plaintext (encrypted cast, SECURITY.md 5).
    $raw = DB::table('payout_accounts')->where('id', $resp->json('data.id'))->value('account_number');
    expect($raw)->not->toBe('0123456789')
        ->and(PayoutAccount::find($resp->json('data.id'))->account_number)->toBe('0123456789');
});

it('denies payout account creation without step-up', function () {
    $this->withToken(b2_token($this->accountant, steppedUp: false))
        ->postJson('/api/v1/payout-accounts', [
            'scope' => 'estate', 'bank_code' => '058', 'account_name' => 'Estate', 'account_number' => '0123456789',
        ], b2_headers($this->estate, 'payout-key-2'))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');
});

it('forbids a resident from listing payout accounts (fraud-target policy)', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident))
        ->getJson('/api/v1/payout-accounts', b2_headers($this->estate))
        ->assertForbidden();
});
