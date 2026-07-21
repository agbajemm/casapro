<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\Refund;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Refunds sit behind an approval gate plus step-up (SECURITY.md 3, checklist
 * item 5). A refund without a fresh step-up window is 403 fields.step_up.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    $this->accountant = b2_member($this->estate, 'accountant');
    b2_bind_tenant($this->estate);
    $this->invoice = Invoice::create(['estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'status' => 'paid', 'amount' => 10_000_000, 'balance' => 0, 'due_at' => now()]);
    $this->payment = Payment::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'invoice_id' => $this->invoice->id,
        'reference' => 'cp_refundable', 'provider' => 'fake', 'provider_reference' => 'FAKE-PAY-1',
        'channel' => 'card', 'amount' => 10_000_000, 'status' => 'success', 'paid_at' => now(),
    ]);
});

it('denies a refund without a fresh step-up window (403 fields.step_up)', function () {
    $this->withToken(b2_token($this->accountant, steppedUp: false))
        ->postJson('/api/v1/payments/'.$this->payment->id.'/refund', ['amount' => 5_000_000], b2_headers($this->estate, 'refund-key-1'))
        ->assertStatus(403)
        ->assertJsonPath('error.fields.step_up', 'required');

    expect(Refund::count())->toBe(0);
});

it('processes a refund with a fresh step-up window and audits it', function () {
    $this->withToken(b2_token($this->accountant, steppedUp: true))
        ->postJson('/api/v1/payments/'.$this->payment->id.'/refund', ['amount' => 5_000_000, 'reason' => 'overpayment'], b2_headers($this->estate, 'refund-key-2'))
        ->assertCreated()
        ->assertJsonPath('data.amount', 5_000_000);

    $this->payment->refresh();
    expect((int) $this->payment->amount_refunded)->toBe(5_000_000)
        ->and($this->payment->status)->toBe('partially_refunded')
        ->and(AuditLog::where('action', 'payment.refunded')->count())->toBe(1);
});

it('forbids a resident from refunding (policy: management only)', function () {
    $resident = b2_member($this->estate, 'resident', $this->unit);

    $this->withToken(b2_token($resident, steppedUp: true))
        ->postJson('/api/v1/payments/'.$this->payment->id.'/refund', ['amount' => 1000], b2_headers($this->estate, 'refund-key-3'))
        ->assertForbidden();
});
