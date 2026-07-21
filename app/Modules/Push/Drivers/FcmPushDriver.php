<?php

namespace App\Modules\Push\Drivers;

use App\Support\Drivers\PushDriver;
use Kreait\Firebase\Exception\Messaging\InvalidArgument;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging;
use Kreait\Firebase\Messaging\RawMessageFromArray;

/**
 * Real FCM delivery over the HTTP v1 API via kreait/firebase-php. Selected only
 * when PUSH_DRIVER=fcm; FakePushDriver stays the default so CI and zero-key dev
 * stay green with no code change (Addendum B B2). Credentials come from
 * FIREBASE_CREDENTIALS (a gitignored service-account JSON), never the database.
 *
 * A REQUESTS entry asks the orchestrator to add the 'fcm' case to
 * DriverServiceProvider (orchestrator-owned); this class self-binds nothing.
 *
 * Return contract for pruning (checklist item 6): send() returns false ONLY for a
 * permanent invalid-token error (UNREGISTERED / invalid argument), which the
 * dispatcher treats as a prune signal. Transient errors (server unavailable,
 * quota) are rethrown so the queued job retries rather than deleting a good token.
 */
class FcmPushDriver implements PushDriver
{
    private ?Messaging $messaging = null;

    public function send(string $deviceToken, string $title, string $body, array $data = []): bool
    {
        try {
            $this->messaging()->send($this->buildRawMessage($deviceToken, $title, $body, $data));

            return true;
        } catch (NotFound|InvalidArgument) {
            // Permanent: the token is unregistered or malformed. Signal a prune.
            return false;
        }
    }

    /** @return array<string,bool> token => accepted (false => prune that token) */
    public function sendToMany(array $deviceTokens, string $title, string $body, array $data = []): array
    {
        $results = [];
        foreach ($deviceTokens as $token) {
            $results[$token] = $this->send($token, $title, $body, $data);
        }

        return $results;
    }

    private function buildRawMessage(string $token, string $title, string $body, array $data): RawMessageFromArray
    {
        $envelope = [
            'token' => $token,
            'notification' => ['title' => $title, 'body' => $body],
            'data' => $data['data'] ?? [],
        ];

        if (! empty($data['android'])) {
            $envelope['android'] = $data['android'];
        }
        if (! empty($data['apns'])) {
            $envelope['apns'] = $data['apns'];
        }

        return new RawMessageFromArray($envelope);
    }

    private function messaging(): Messaging
    {
        if ($this->messaging === null) {
            $credentials = config('services.firebase.credentials', env('FIREBASE_CREDENTIALS'));
            $this->messaging = (new Factory)->withServiceAccount($credentials)->createMessaging();
        }

        return $this->messaging;
    }
}
