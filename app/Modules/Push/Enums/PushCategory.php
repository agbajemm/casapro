<?php

namespace App\Modules\Push\Enums;

/**
 * The B4 category map. Each category owns its Android notification channel id, its
 * iOS thread id, a default TTL, and whether it is urgent by default (the urgent
 * set bypasses quiet hours, push.md Section 4). TTLs: access expires in 30 min
 * (a stale "guest at the gate" helps no one); community mentions in 60 min;
 * money/operations/stay/announcements are long lived (null TTL, no expiry).
 */
enum PushCategory: string
{
    case Access = 'access';
    case Money = 'money';
    case Community = 'community';
    case Operations = 'operations';
    case Stay = 'stay';
    case Announcements = 'announcements';

    /** Android notification channel id (created client-side at first run, B5). */
    public function androidChannel(): string
    {
        return $this->value;
    }

    /** iOS thread id groups a category's notifications in Notification Center. */
    public function iosThread(): string
    {
        return $this->value;
    }

    /** Default TTL in seconds, or null for long lived / no expiry. */
    public function defaultTtl(): ?int
    {
        return match ($this) {
            self::Access => 1800,
            self::Community => 3600,
            default => null,
        };
    }

    /**
     * Whether the category is urgent by default. Only Access (visitor at gate,
     * code used, check-in ready) bypasses quiet hours by default; every other
     * category is quiet-hours held unless a specific template flags urgency
     * (SOS acknowledgment, security notice, manager @everyone).
     */
    public function defaultUrgent(): bool
    {
        return $this === self::Access;
    }

    /** The fixed contract category set (push.md Section 3). */
    public static function keys(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
