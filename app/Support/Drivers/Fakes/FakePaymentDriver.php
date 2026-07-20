<?php

namespace App\Support\Drivers\Fakes;

use App\Support\Drivers\PaymentDriver;
use Illuminate\Support\Str;

class FakePaymentDriver implements PaymentDriver
{
    /** @var array<string, array> transactions by reference, for verify() round trips */
    private array $transactions = [];

    public function createVirtualAccount(int $estateId, int $unitId, array $customer): array
    {
        return [
            'provider' => 'fake',
            'account_number' => '99'.str_pad((string) $unitId, 8, '0', STR_PAD_LEFT),
            'bank_name' => 'CasaPro Test Bank',
            'account_name' => $customer['name'] ?? 'Unit '.$unitId,
        ];
    }

    public function initializeTransaction(int $estateId, string $email, int $amountKobo, array $metadata = []): array
    {
        $reference = 'FAKE-'.Str::upper(Str::random(12));

        $this->transactions[$reference] = [
            'status' => 'success',
            'amount' => $amountKobo,
            'email' => $email,
            'metadata' => $metadata,
        ];

        return [
            'reference' => $reference,
            'checkout_url' => url('/dev/fake-checkout/'.$reference),
        ];
    }

    public function verifyTransaction(string $reference): array
    {
        return $this->transactions[$reference]
            ?? ['status' => 'success', 'amount' => 0, 'reference' => $reference];
    }

    public function transfer(int $estateId, array $recipient, int $amountKobo, string $reason): array
    {
        return [
            'reference' => 'FAKE-TRF-'.Str::upper(Str::random(10)),
            'status' => 'success',
        ];
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        return $signature === hash_hmac('sha512', $payload, 'fake-secret');
    }
}
