<?php

namespace App\Modules\Push\Messages;

use App\Modules\Push\Enums\PushCategory;
use App\Modules\Push\Support\RedactionGuard;

/**
 * The value a notification's toPush() returns. This is the convention downstream
 * builders (B8 and every module with a notification) adopt: build a PushMessage
 * with a category, a redaction-safe title and body, a route deep link identical to
 * the email deep link, a collapse key, and optional urgency / TTL overrides. The
 * message never carries raw sensitive fields; templates render safe copy and this
 * object refuses to finalize copy that trips the B3 guard.
 *
 * Fluent example (see App\Modules\Push\Templates\PushTemplates for the catalog):
 *
 *   PushMessage::for(PushCategory::Access)
 *       ->title('Guest at the gate')
 *       ->body('Your guest Chidinma has arrived.')
 *       ->route('/access/gate-logs/55210')
 *       ->collapseKey('gate-arrival-55210')
 *       ->urgent();
 */
class PushMessage
{
    private string $title = '';

    private string $body = '';

    private string $route = '/notifications';

    private ?string $collapseKey = null;

    private ?string $notificationId = null;

    private ?int $estateId = null;

    private ?int $ttl = null;

    private ?bool $urgentOverride = null;

    /** @var array<string,scalar> extra flat data keys merged into the FCM data map */
    private array $data = [];

    private function __construct(public readonly PushCategory $category) {}

    public static function for(PushCategory $category): self
    {
        return new self($category);
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function body(string $body): self
    {
        $this->body = $body;

        return $this;
    }

    public function route(string $route): self
    {
        $this->route = $route;

        return $this;
    }

    public function collapseKey(?string $key): self
    {
        $this->collapseKey = $key;

        return $this;
    }

    public function notificationId(?string $id): self
    {
        $this->notificationId = $id;

        return $this;
    }

    public function estateId(?int $estateId): self
    {
        $this->estateId = $estateId;

        return $this;
    }

    /** Override the category default TTL (seconds); null keeps the category default. */
    public function ttl(?int $seconds): self
    {
        $this->ttl = $seconds;

        return $this;
    }

    /** Force urgency (bypasses quiet hours). The urgent set is server-defined. */
    public function urgent(bool $urgent = true): self
    {
        $this->urgentOverride = $urgent;

        return $this;
    }

    /** @param array<string,scalar> $data */
    public function data(array $data): self
    {
        $this->data = array_merge($this->data, $data);

        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getRoute(): string
    {
        return $this->route;
    }

    public function getCollapseKey(): ?string
    {
        return $this->collapseKey;
    }

    public function getNotificationId(): ?string
    {
        return $this->notificationId;
    }

    public function getEstateId(): ?int
    {
        return $this->estateId;
    }

    public function getExtraData(): array
    {
        return $this->data;
    }

    /** Effective TTL: the explicit override, else the category default. */
    public function effectiveTtl(): ?int
    {
        return $this->ttl ?? $this->category->defaultTtl();
    }

    /** Urgency: explicit override, else the category default (Access only). */
    public function isUrgent(): bool
    {
        return $this->urgentOverride ?? $this->category->defaultUrgent();
    }

    /**
     * Assert the redaction rule. Called centrally before every dispatch and hold,
     * so no ad hoc path can bypass the templates and leak to a lock screen.
     */
    public function assertRedactionSafe(): void
    {
        RedactionGuard::assert($this->title, $this->body);
    }
}
