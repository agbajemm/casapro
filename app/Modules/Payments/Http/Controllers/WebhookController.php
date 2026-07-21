<?php

namespace App\Modules\Payments\Http\Controllers;

use App\Modules\Payments\Jobs\ReconcilePaymentJob;
use App\Modules\Payments\Models\WebhookEvent;
use App\Support\Drivers\PaymentDriver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Paystack webhook receiver (billing.md, SECURITY.md 9). PUBLIC NO-TENANT.
 *
 * Order is exactly: read the raw body, HMAC-SHA512 verify with hash_equals
 * (mismatch is 401 and never processed), dedupe on (provider, event_signature),
 * reject stale/implausible timestamps, then durably enqueue reconciliation and
 * ack 200 fast. Re-verification against the provider happens inside the job
 * before any credit, so a forged-but-somehow-valid body still cannot credit.
 */
class WebhookController
{
    private const STALE_TOLERANCE_HOURS = 24;

    public function __invoke(Request $request, PaymentDriver $driver): JsonResponse
    {
        // 1. Raw body before any framework parsing.
        $raw = $request->getContent();
        $signature = (string) $request->header('x-paystack-signature', '');

        // 2. Constant-time HMAC verify. A bad signature is 401 and never processes.
        if (! $driver->verifyWebhookSignature($raw, $signature)) {
            return response()->json([
                'error' => ['code' => 'unauthenticated', 'message' => 'Invalid webhook signature.'],
            ], 401);
        }

        $payload = json_decode($raw, true) ?: [];
        $data = $payload['data'] ?? [];
        $eventSignature = ($data['id'] ?? '').':'.($data['reference'] ?? '');

        // 3. Dedupe on the unique (provider, event_signature). A duplicate acks 200
        //    with no reprocessing.
        $existing = WebhookEvent::where('provider', 'paystack')->where('event_signature', $eventSignature)->first();
        if ($existing) {
            return response()->json(['data' => ['received' => true]]);
        }

        $event = WebhookEvent::create([
            'provider' => 'paystack',
            'event_signature' => $eventSignature,
            'event_type' => $payload['event'] ?? null,
            'reference' => $data['reference'] ?? null,
            'payload' => $payload,
            'status' => 'received',
            'created_at' => now(),
        ]);

        // 4. Stale / implausible timestamp: log and ack 200 without crediting.
        if ($this->isStale($data)) {
            $event->forceFill(['status' => 'stale', 'processed_at' => now()])->save();

            return response()->json(['data' => ['received' => true]]);
        }

        // 5 + 6. Durably enqueue reconciliation (re-verify + credit happen there),
        //         then ack 200 fast so Paystack does not retry a handled event.
        ReconcilePaymentJob::dispatch([
            'reference' => $data['reference'] ?? '',
            'account_number' => $data['authorization']['receiver_bank_account_number'] ?? ($data['account_number'] ?? null),
            'amount' => (int) ($data['amount'] ?? 0),
        ], $event->id);

        return response()->json(['data' => ['received' => true]]);
    }

    private function isStale(array $data): bool
    {
        $paidAt = $data['paid_at'] ?? ($data['paidAt'] ?? null);

        if (! $paidAt) {
            return false;
        }

        try {
            $ts = Carbon::parse($paidAt);
        } catch (\Throwable) {
            return true;
        }

        return $ts->isBefore(now()->subHours(self::STALE_TOLERANCE_HOURS))
            || $ts->isAfter(now()->addHour());
    }
}
