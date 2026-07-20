<?php

namespace App\Support\Drivers;

/**
 * Payment rail abstraction (PLAYBOOK Section 2.8). Amounts are integer kobo.
 * Paystack implements this in Phase 3 (B2); FakePaymentDriver serves dev and tests.
 */
interface PaymentDriver
{
    /** Create a dedicated virtual account for a unit. Returns provider payload. */
    public function createVirtualAccount(int $estateId, int $unitId, array $customer): array;

    /** Initialize a checkout transaction. Returns ['reference' => ..., 'checkout_url' => ...]. */
    public function initializeTransaction(int $estateId, string $email, int $amountKobo, array $metadata = []): array;

    /** Verify a transaction by reference. Returns ['status' => 'success'|'failed', 'amount' => kobo, ...]. */
    public function verifyTransaction(string $reference): array;

    /** Send a transfer (e.g. deposit refund). Returns ['reference' => ..., 'status' => ...]. */
    public function transfer(int $estateId, array $recipient, int $amountKobo, string $reason): array;

    /** Validate a webhook signature against the raw payload. */
    public function verifyWebhookSignature(string $payload, string $signature): bool;
}
