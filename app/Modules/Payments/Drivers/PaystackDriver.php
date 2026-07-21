<?php

namespace App\Modules\Payments\Drivers;

use App\Support\Drivers\PaymentDriver;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Paystack implementation of the App\Support\Drivers\PaymentDriver interface
 * (B2.md). Selected only when PAYMENT_DRIVER=paystack; FakePaymentDriver stays
 * the default so tests and zero-key dev stay green. Callers depend only on the
 * interface, so swapping providers touches no caller.
 *
 * The secret key and base URL are config values (config/services.php is
 * orchestrator-owned; the required keys are filed in docs/DEPS.md). This class is
 * never exercised by CI because the flag defaults to fake.
 */
class PaystackDriver implements PaymentDriver
{
    private string $secret;

    private string $base;

    public function __construct(?string $secret = null, ?string $base = null)
    {
        $this->secret = $secret ?? (string) config('services.paystack.secret_key');
        $this->base = rtrim($base ?? (string) config('services.paystack.base_url', 'https://api.paystack.co'), '/');
    }

    public function createVirtualAccount(int $estateId, int $unitId, array $customer): array
    {
        $customerRes = $this->post('/customer', [
            'email' => $customer['email'] ?? "unit-{$unitId}@casaproos.com",
            'first_name' => $customer['name'] ?? "Unit {$unitId}",
        ]);

        $dva = $this->post('/dedicated_account', [
            'customer' => $customerRes['data']['customer_code'] ?? null,
            'preferred_bank' => $customer['preferred_bank'] ?? 'wema-bank',
        ]);

        $data = $dva['data'] ?? [];

        return [
            'provider' => 'paystack',
            'provider_reference' => $data['id'] ?? null,
            'account_number' => $data['account_number'] ?? '',
            'bank_name' => $data['bank']['name'] ?? 'Paystack DVA',
            'account_name' => $data['account_name'] ?? ($customer['name'] ?? "Unit {$unitId}"),
        ];
    }

    public function initializeTransaction(int $estateId, string $email, int $amountKobo, array $metadata = []): array
    {
        $res = $this->post('/transaction/initialize', [
            'email' => $email,
            'amount' => $amountKobo, // Paystack expects the smallest currency unit (kobo).
            'metadata' => $metadata,
        ]);

        return [
            'reference' => $res['data']['reference'] ?? '',
            'checkout_url' => $res['data']['authorization_url'] ?? '',
        ];
    }

    public function verifyTransaction(string $reference): array
    {
        $res = $this->get("/transaction/verify/{$reference}");
        $data = $res['data'] ?? [];

        return [
            'status' => ($data['status'] ?? 'failed') === 'success' ? 'success' : 'failed',
            'amount' => (int) ($data['amount'] ?? 0),
            'reference' => $reference,
            'paid_at' => $data['paid_at'] ?? null,
        ];
    }

    public function transfer(int $estateId, array $recipient, int $amountKobo, string $reason): array
    {
        $recipientRes = $this->post('/transferrecipient', [
            'type' => 'nuban',
            'name' => $recipient['account_name'] ?? 'Payout',
            'account_number' => $recipient['account_number'] ?? '',
            'bank_code' => $recipient['bank_code'] ?? '',
            'currency' => 'NGN',
        ]);

        $res = $this->post('/transfer', [
            'source' => 'balance',
            'amount' => $amountKobo,
            'recipient' => $recipientRes['data']['recipient_code'] ?? null,
            'reason' => $reason,
        ]);

        return [
            'reference' => $res['data']['reference'] ?? '',
            'status' => $res['data']['status'] ?? 'pending',
        ];
    }

    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        if ($this->secret === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha512', $payload, $this->secret), $signature);
    }

    private function get(string $path): array
    {
        return $this->request('get', $path);
    }

    private function post(string $path, array $body): array
    {
        return $this->request('post', $path, $body);
    }

    private function request(string $method, string $path, array $body = []): array
    {
        if ($this->secret === '') {
            throw new RuntimeException('Paystack secret key is not configured (see docs/DEPS.md).');
        }

        $response = Http::withToken($this->secret)
            ->acceptJson()
            ->{$method}($this->base.$path, $body);

        if (! $response->successful()) {
            throw new RuntimeException('Paystack request failed: '.$response->status());
        }

        return $response->json() ?? [];
    }
}
