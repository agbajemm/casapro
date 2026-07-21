<?php

namespace App\Modules\Push\Support;

use App\Modules\Push\Messages\PushMessage;

/**
 * Builds the exact FCM data-message payload the contract pins (push.md Section 3).
 * Delivered as a data message so the Flutter app routes it identically to the
 * email deep links (same route table). The data map always carries route,
 * estate_id, category, collapse_key, and notification_id; Android gets its channel
 * id + collapse key + ttl, iOS gets its thread id + collapse id + expiration.
 */
class PushEnvelope
{
    public function __construct(private readonly PushMessage $message) {}

    public function notification(): array
    {
        return [
            'title' => $this->message->getTitle(),
            'body' => $this->message->getBody(),
        ];
    }

    /** The flat data map (all values strings, per FCM data-message rules). */
    public function data(): array
    {
        $base = [
            'route' => $this->message->getRoute(),
            'estate_id' => $this->message->getEstateId() === null ? '' : (string) $this->message->getEstateId(),
            'category' => $this->message->category->value,
            'collapse_key' => (string) ($this->message->getCollapseKey() ?? ''),
            'notification_id' => (string) ($this->message->getNotificationId() ?? ''),
        ];

        foreach ($this->message->getExtraData() as $key => $value) {
            $base[$key] = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }

        return $base;
    }

    public function android(): array
    {
        $android = [
            'notification' => ['channel_id' => $this->message->category->androidChannel()],
        ];

        if ($collapse = $this->message->getCollapseKey()) {
            $android['collapse_key'] = $collapse;
        }

        if ($ttl = $this->message->effectiveTtl()) {
            $android['ttl'] = $ttl.'s';
        }

        return $android;
    }

    public function apns(): array
    {
        $headers = [];

        if ($collapse = $this->message->getCollapseKey()) {
            $headers['apns-collapse-id'] = $collapse;
        }

        if ($ttl = $this->message->effectiveTtl()) {
            $headers['apns-expiration'] = (string) (now()->timestamp + $ttl);
        }

        return [
            'headers' => $headers,
            'payload' => ['aps' => ['thread-id' => $this->message->category->iosThread()]],
        ];
    }

    /** The complete message array (used by the FCM driver and asserted in tests). */
    public function toArray(): array
    {
        return [
            'notification' => $this->notification(),
            'data' => $this->data(),
            'android' => $this->android(),
            'apns' => $this->apns(),
        ];
    }
}
