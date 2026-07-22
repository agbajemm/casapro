<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\WalletService;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\WebhookEvent;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 3 (SECURITY.md 9).
 *
 * The Paystack webhook must: reject a bad HMAC signature (401, nothing
 * persisted, nothing credited); dedupe a replayed event id (single credit);
 * reject a stale/implausibly-future timestamp (200 ack, no credit). The fast
 * test suite drives the FakePaymentDriver whose HMAC secret is 'fake-secret'.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    $this->unit = b2_unit($this->estate);
    b2_bind_tenant($this->estate);

    $this->invoice = Invoice::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id,
        'status' => 'issued', 'amount' => 12_000_000, 'balance' => 12_000_000, 'due_at' => now(),
    ]);
    $this->payment = Payment::create([
        'estate_id' => $this->estate->id, 'unit_id' => $this->unit->id, 'invoice_id' => $this->invoice->id,
        'reference' => 'cp_wh_'.$this->invoice->id, 'provider' => 'fake',
        'provider_reference' => 'WH-REF-1', 'channel' => 'card', 'amount' => 12_000_000, 'status' => 'pending',
    ]);
});

function secWebhookBody(string $ref, int $amount = 12_000_000, ?string $paidAt = null): string
{
    return json_encode([
        'event' => 'charge.success',
        'data' => ['id' => 5551212, 'reference' => $ref, 'amount' => $amount, 'paid_at' => $paidAt ?? now()->toIso8601String()],
    ]);
}

function secWebhookSign(string $body): string
{
    return hash_hmac('sha512', $body, 'fake-secret');
}

function secPostWebhook($test, string $body, string $signature)
{
    return $test->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
        'HTTP_x-paystack-signature' => $signature, 'CONTENT_TYPE' => 'application/json',
    ], $body);
}

it('rejects a forged signature: 401, no event stored, no credit (forgery)', function () {
    $body = secWebhookBody('WH-REF-1');

    secPostWebhook($this, $body, 'deadbeef-not-a-signature')->assertStatus(401);

    expect(WebhookEvent::count())->toBe(0)
        ->and(Payment::find($this->payment->id)->status)->toBe('pending');

    $wallet = app(WalletService::class)->forUnit($this->estate->id, $this->unit->id);
    expect((int) $wallet->balance)->toBe(0);
});

it('rejects a body tampered after signing (HMAC covers the exact bytes)', function () {
    $body = secWebhookBody('WH-REF-1', amount: 12_000_000);
    $sig = secWebhookSign($body);

    // Attacker inflates the amount but keeps the signature of the original body.
    $tampered = secWebhookBody('WH-REF-1', amount: 999_000_000);
    secPostWebhook($this, $tampered, $sig)->assertStatus(401);

    expect(WebhookEvent::count())->toBe(0);
});

it('dedupes a replayed event id and never double-credits (replay)', function () {
    $body = secWebhookBody('WH-REF-1');
    $sig = secWebhookSign($body);

    secPostWebhook($this, $body, $sig)->assertOk()->assertJsonPath('data.received', true);
    secPostWebhook($this, $body, $sig)->assertOk()->assertJsonPath('data.received', true);

    expect(WebhookEvent::count())->toBe(1);

    $wallet = app(WalletService::class)->forUnit($this->estate->id, $this->unit->id);
    expect((int) $wallet->balance)->toBe(12_000_000);
});

it('rejects a stale timestamp: 200 ack, marked stale, no credit', function () {
    $body = secWebhookBody('WH-REF-1', paidAt: now()->subDays(3)->toIso8601String());

    secPostWebhook($this, $body, secWebhookSign($body))->assertOk();

    expect(WebhookEvent::where('status', 'stale')->count())->toBe(1)
        ->and(Payment::find($this->payment->id)->status)->toBe('pending');
});

it('rejects an implausibly-future timestamp: no credit', function () {
    $body = secWebhookBody('WH-REF-1', paidAt: now()->addDays(2)->toIso8601String());

    secPostWebhook($this, $body, secWebhookSign($body))->assertOk();

    $wallet = app(WalletService::class)->forUnit($this->estate->id, $this->unit->id);
    expect((int) $wallet->balance)->toBe(0);
});
