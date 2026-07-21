<?php

namespace App\Modules\Messaging\Notifications;

/**
 * Base for M14 notification payloads. One stack, three rails (push.md): the same
 * object yields the in-app row (toDatabase), the email (toMail), and the B9 push
 * frame (toPush). B9's channel activates toPush when the FCM rail lands; until
 * then MessagingNotifier delivers the in-app and email rails through B1's
 * NotificationWriter. Titles and bodies are redaction-safe (never codes, never
 * private bodies beyond a short preview), per push.md central-template rules.
 */
abstract class MessagingNotification
{
    public function __construct(
        public readonly int $estateId,
        public readonly int $channelId,
        public readonly ?int $messageId = null,
    ) {}

    /** Notification category key (drives the in-app filter and email gate). */
    abstract public function category(): string;

    abstract public function title(): string;

    abstract public function body(): ?string;

    /** Whether the A2 matrix delivers this event by email immediately. */
    abstract public function emailsImmediately(): bool;

    /** Deep link to the exact message (A2: every email deep-links). */
    public function deepLink(): string
    {
        $target = $this->messageId
            ? "/messaging/channels/{$this->channelId}?message={$this->messageId}"
            : "/messaging/channels/{$this->channelId}";

        return $target;
    }

    /**
     * B9 push frame (push.md Section 3). Redacted: title + short body + a data
     * payload carrying the route deep link, estate id, category, collapse key and
     * a category-tuned TTL. B9 consumes this next to toDatabase/toMail.
     *
     * @return array{title:string, body:?string, data:array<string,mixed>}
     */
    public function toPush(): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'data' => [
                'route' => $this->deepLink(),
                'estate_id' => $this->estateId,
                'category' => $this->category(),
                'collapse_key' => 'msg-'.$this->channelId,
                'ttl' => 3600,
            ],
        ];
    }
}
