<?php

namespace App\Modules\Push\Services;

use App\Models\User;
use App\Modules\Core\Models\NotificationPreference;
use App\Modules\Push\Enums\PushCategory;

/**
 * Reads the per-user push preferences that layer on B1's base notification
 * preferences (core.md 3.9, push.md Section 2). The row is NO-TENANT (estate_id
 * null). This module never writes the preference row (that endpoint is B1's
 * MeController); it only interprets the category toggles, the quiet-hours window,
 * and the message preview_level when deciding whether and how to push.
 *
 * Category push defaults to enabled when a category key is absent, matching the
 * push.md GET example (every category push:true by default); a user opts out per
 * category via PUT /me/notification-preferences.
 */
class PushPreferences
{
    public function __construct(private readonly User $user)
    {
        $this->pref = NotificationPreference::firstOrNew(
            ['user_id' => $user->id, 'estate_id' => null],
        );
    }

    private NotificationPreference $pref;

    public static function for(User $user): self
    {
        return new self($user);
    }

    /** Is push enabled for this category? Absent key defaults to true. */
    public function pushEnabled(PushCategory $category): bool
    {
        $categories = $this->pref->categories ?? [];
        $entry = $categories[$category->value] ?? null;

        if (is_array($entry) && array_key_exists('push', $entry)) {
            return (bool) $entry['push'];
        }

        // A global push channel opt-out (channels.push === false) suppresses all
        // categories; otherwise default on per the contract GET shape.
        $channels = $this->pref->channels ?? [];
        if (array_key_exists('push', $channels)) {
            return (bool) $channels['push'];
        }

        return true;
    }

    /** Message preview level for community copy: full | sender | generic. */
    public function previewLevel(): string
    {
        $level = $this->pref->getAttribute('preview_level') ?? 'sender';

        return in_array($level, ['full', 'sender', 'generic'], true) ? $level : 'sender';
    }

    /** The quiet-hours window (defaults on, 22:00 to 07:00 Africa/Lagos, B4). */
    public function quietHours(): array
    {
        $qh = $this->pref->quiet_hours ?? [];

        return [
            'enabled' => $qh['enabled'] ?? true,
            'start' => $qh['start'] ?? '22:00',
            'end' => $qh['end'] ?? '07:00',
            'timezone' => $qh['timezone'] ?? 'Africa/Lagos',
        ];
    }
}
