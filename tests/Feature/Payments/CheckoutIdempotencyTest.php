<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Payments\Models\Payment;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Checkout idempotency (SECURITY.md 8, checklist item 4). A replayed key returns
 * the original body with meta.idempotent_replay: true; a same-key different-body
 * request is a 409.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    $this->resident = b2_member($this->estate, 'resident', $this->unit);
    b2_bind_tenant($this->estate);
    $this->invoice = Invoice::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id,
        'status' => 'issued', 'amount' => 15_000_000, 'balance' => 15_000_000, 'due_at' => now(),
    ]);
});

it('requires an Idempotency-Key on checkout', function () {
    $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $this->invoice->id, 'channel' => 'card'], b2_headers($this->estate))
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed');
});

it('replays the original response for a repeated key and never charges twice', function () {
    $key = 'idem-key-alpha';

    $first = $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $this->invoice->id, 'channel' => 'card'], b2_headers($this->estate, $key))
        ->assertCreated();
    $paymentId = $first->json('data.payment_id');

    $replay = $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $this->invoice->id, 'channel' => 'card'], b2_headers($this->estate, $key))
        ->assertCreated()
        ->assertJsonPath('meta.idempotent_replay', true);

    // Same payment id: no second execution.
    expect($replay->json('data.payment_id'))->toBe($paymentId)
        ->and(Payment::count())->toBe(1);
});

it('409s a same-key different-body request (idempotency_replay)', function () {
    $key = 'idem-key-beta';
    $other = Invoice::create(['estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'status' => 'issued', 'amount' => 9_000_000, 'balance' => 9_000_000, 'due_at' => now()]);

    $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $this->invoice->id, 'channel' => 'card'], b2_headers($this->estate, $key))
        ->assertCreated();

    $this->withToken(b2_token($this->resident))
        ->postJson('/api/v1/checkout', ['invoice_id' => $other->id, 'channel' => 'card'], b2_headers($this->estate, $key))
        ->assertStatus(409)
        ->assertJsonPath('error.code', 'idempotency_replay');
});
