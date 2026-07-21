<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\WalletService;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\WebhookEvent;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Paystack webhook abuse cases (SECURITY.md 9, B2 DoD): forged signature
 * rejected, dedupe on replay, no double credit, stale rejection.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    b2_bind_tenant($this->estate);

    $this->invoice = Invoice::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id,
        'status' => 'issued', 'amount' => 15_000_000, 'balance' => 15_000_000, 'due_at' => now(),
    ]);
    $this->payment = Payment::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'invoice_id' => $this->invoice->id,
        'reference' => 'cp_'.$this->invoice->id.'_seed', 'provider' => 'fake',
        'provider_reference' => 'FAKE-REF-777', 'channel' => 'card', 'amount' => 15_000_000, 'status' => 'pending',
    ]);
});

function b2_sign(string $body): string
{
    // FakePaymentDriver verifies with this secret.
    return hash_hmac('sha512', $body, 'fake-secret');
}

function b2_webhook_body(string $ref, int $amount = 15_000_000, ?string $paidAt = null): string
{
    return json_encode([
        'event' => 'charge.success',
        'data' => [
            'id' => 900123,
            'reference' => $ref,
            'amount' => $amount,
            'paid_at' => $paidAt ?? now()->toIso8601String(),
        ],
    ]);
}

it('rejects a forged signature with 401 and never processes the event (abuse case)', function () {
    $body = b2_webhook_body('FAKE-REF-777');

    $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
        'HTTP_x-paystack-signature' => 'deadbeef-not-a-real-signature',
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertStatus(401);

    expect(WebhookEvent::count())->toBe(0)
        ->and(Payment::find($this->payment->id)->status)->toBe('pending');
});

it('reconciles a valid webhook: wallet credited, invoice paid, receipt path fired', function () {
    $body = b2_webhook_body('FAKE-REF-777');

    $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
        'HTTP_x-paystack-signature' => b2_sign($body),
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertOk()->assertJsonPath('data.received', true);

    $this->invoice->refresh();
    expect($this->invoice->status)->toBe('paid')
        ->and((int) $this->invoice->balance)->toBe(0)
        ->and(Payment::find($this->payment->id)->status)->toBe('success');

    $wallet = app(WalletService::class)->forUnit($this->estate->id, $this->unit->id);
    expect((int) $wallet->balance)->toBe(15_000_000);
});

it('dedupes a replayed webhook and never double-credits (idempotency abuse case)', function () {
    $body = b2_webhook_body('FAKE-REF-777');
    $headers = ['HTTP_x-paystack-signature' => b2_sign($body), 'CONTENT_TYPE' => 'application/json'];

    $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], $headers, $body)->assertOk();
    // Replay the identical event.
    $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], $headers, $body)->assertOk()->assertJsonPath('data.received', true);

    expect(WebhookEvent::count())->toBe(1);

    $wallet = app(WalletService::class)->forUnit($this->estate->id, $this->unit->id);
    // Credited exactly once despite the replay.
    expect((int) $wallet->balance)->toBe(15_000_000);
});

it('rejects a stale event: acks 200 but does not credit', function () {
    $body = b2_webhook_body('FAKE-REF-777', paidAt: now()->subDays(3)->toIso8601String());

    $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
        'HTTP_x-paystack-signature' => b2_sign($body),
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertOk();

    expect(WebhookEvent::where('status', 'stale')->count())->toBe(1)
        ->and(Payment::find($this->payment->id)->status)->toBe('pending');

    $wallet = app(WalletService::class)->forUnit($this->estate->id, $this->unit->id);
    expect((int) $wallet->balance)->toBe(0);
});
