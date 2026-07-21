<?php

namespace App\Modules\Amenities\Notifications;

use App\Modules\Core\Services\NotificationWriter;

/**
 * Base for M8 Amenities notifications. One stack, three rails (push.md): the same
 * object yields the in-app row (toDatabase), the email (toMail) and the B9 push frame
 * (toPush). Delivery rides B1's NotificationWriter; B9's push channel consumes
 * toPush() when the FCM rail lands (no 'push' channel is registered here). Titles and
 * bodies are redaction-safe: never balances, codes, tokens or private detail (push.md
 * central-template rule). Quiet-by-default: resident booking confirmations sit in the
 * 'stay' category and do not email unless a concrete notice opts in.
 */
abstract class AmenityNotification
{
    public function __construct(public readonly int $estateId) {}

    /** Fixed push/notification category for resident booking notices (push.md set). */
    public function category(): string
    {
        return 'stay';
    }

    abstract public function title(): string;

    abstract public function body(): ?string;

    abstract public function deepLink(): string;

    /** Whether this notice also emails immediately (quiet-by-default: false). */
    public function emailsImmediately(): bool
    {
        return false;
    }

    /** Category-tuned TTL in seconds. */
    protected function ttl(): int
    {
        return 86_400;
    }

    /** Collapse key groups a burst to one visible notification (push.md). */
    abstract protected function collapseKey(): string;

    /**
     * In-app row shape written to the shared notifications feed.
     *
     * @return array<string,mixed>
     */
    public function toDatabase(): array
    {
        return [
            'category' => $this->category(),
            'title' => $this->title(),
            'body' => $this->body(),
            'deep_link' => $this->deepLink(),
            'estate_id' => $this->estateId,
        ];
    }

    /**
     * Redacted email representation (subject + short body + deep link).
     *
     * @return array<string,mixed>
     */
    public function toMail(): array
    {
        return [
            'subject' => $this->title(),
            'body' => $this->body(),
            'action_url' => $this->deepLink(),
        ];
    }

    /**
     * B9 push frame (push.md Section 3). Redacted title/body plus a data payload
     * carrying the route deep link, estate id, category, collapse key and TTL.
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
                'collapse_key' => $this->collapseKey(),
                'ttl' => $this->ttl(),
            ],
        ];
    }

    /** Write the in-app (and, if opted in, email) rails for one recipient. */
    public function deliver(NotificationWriter $writer, int $recipientId): void
    {
        $writer->push(
            user: $recipientId,
            category: $this->category(),
            title: $this->title(),
            body: $this->body(),
            deepLink: $this->deepLink(),
            estateId: $this->estateId,
            email: $this->emailsImmediately(),
        );
    }
}
