<?php

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Wallet;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\WebhookEvent;

require_once __DIR__.'/../b2_helpers.php';

/*
 * Ratification of B4's amenity-booking payment seam on the B2 rails. An
 * amenity_booking Payment carries purpose=amenity_booking with unit_id and
 * invoice_id NULL so B2 reconciliation never mis-credits a wallet or an invoice.
 * This proves such a payment flows through the webhook receiver cleanly:
 * verified, marked success, no wallet created, no invoice touched, no crash, and
 * it never appears in the billing Match/Reject queue.
 */

beforeEach(function () {
    $this->estate = b2_estate();
    b2_bind_tenant($this->estate);

    // The Payment B4's BookingCheckout::charge creates on our rails.
    $this->payment = Payment::create([
        'estate_id' => $this->estate->id,
        'unit_id' => null,
        'invoice_id' => null,
        'reference' => 'cp_amenity_1',
        'provider' => 'fake',
        'provider_reference' => 'FAKE-AMEN-REF',
        'channel' => 'card',
        'amount' => 3_000_000,
        'status' => 'pending',
        'purpose' => 'amenity_booking',
    ]);
});

function b2_amenity_webhook(string $ref, int $amount): array
{
    $body = json_encode([
        'event' => 'charge.success',
        'data' => ['id' => 55001, 'reference' => $ref, 'amount' => $amount, 'paid_at' => now()->toIso8601String()],
    ]);

    return [$body, hash_hmac('sha512', $body, 'fake-secret')];
}

it('reconciles an amenity_booking payment through the webhook without touching wallets or invoices', function () {
    [$body, $signature] = b2_amenity_webhook('FAKE-AMEN-REF', 3_000_000);

    $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
        'HTTP_x-paystack-signature' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertOk()->assertJsonPath('data.received', true);

    $this->payment->refresh();

    // Settled cleanly.
    expect($this->payment->status)->toBe('success')
        ->and($this->payment->paid_at)->not->toBeNull()
        ->and($this->payment->purpose)->toBe('amenity_booking');

    // No wallet was created or credited, and no invoice exists to mis-match.
    expect(Wallet::withoutEstateScope()->count())->toBe(0)
        ->and(Invoice::withoutEstateScope()->count())->toBe(0);

    // The webhook event was processed (durable enqueue ran).
    expect(WebhookEvent::where('status', 'processed')->count())->toBe(1);
});

it('excludes amenity_booking payments from the billing reconciliation queue', function () {
    // Settle the amenity payment.
    [$body, $signature] = b2_amenity_webhook('FAKE-AMEN-REF', 3_000_000);
    $this->call('POST', '/api/v1/webhooks/paystack', [], [], [], [
        'HTTP_x-paystack-signature' => $signature,
        'CONTENT_TYPE' => 'application/json',
    ], $body)->assertOk();

    $accountant = b2_member($this->estate, 'accountant');

    $this->withToken(b2_token($accountant))
        ->getJson('/api/v1/billing/reconciliation', b2_headers($this->estate))
        ->assertOk()
        // Amenity money is invisible to the invoice reconciliation surface.
        ->assertJsonPath('data.auto_matched_count', 0)
        ->assertJsonPath('data.unmatched_count', 0);
});
