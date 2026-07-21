<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Per-user base notification preferences (core.md 3.9). Push (B9) layers
 * additively: it adds the operations/stay/announcements categories, the per
 * category push key, and the message preview_level (push.md Section 2). This
 * model surfaces those on GET/PUT so the preference is honored end to end.
 */
class NotificationPreference extends Model
{
    protected $fillable = ['user_id', 'estate_id', 'channels', 'categories', 'quiet_hours', 'preview_level'];

    /** The push category set (push.md Section 3, PushCategory enum). */
    public const PUSH_CATEGORIES = ['access', 'money', 'community', 'operations', 'stay', 'announcements'];

    protected function casts(): array
    {
        return [
            'channels' => 'array',
            'categories' => 'array',
            'quiet_hours' => 'array',
        ];
    }

    public static function defaults(): array
    {
        return [
            'channels' => ['in_app' => true, 'email' => true, 'push' => false],
            'categories' => [
                'money' => ['in_app' => true, 'email' => true, 'push' => true],
                'access' => ['in_app' => true, 'email' => false, 'push' => true],
                'community' => ['in_app' => true, 'email' => false, 'push' => false],
            ],
            'quiet_hours' => null,
            'preview_level' => 'sender',
        ];
    }

    /**
     * The stored category map overlaid so every push category exposes a push key
     * (absent defaults to true, matching push.md). This is what GET returns so a
     * client can toggle push per category.
     */
    public function categoriesWithPush(): array
    {
        $categories = $this->categories ?? [];

        foreach (self::PUSH_CATEGORIES as $category) {
            $entry = $categories[$category] ?? [];
            if (! array_key_exists('push', $entry)) {
                $entry['push'] = true;
            }
            $categories[$category] = $entry;
        }

        return $categories;
    }

    public function previewLevel(): string
    {
        $level = $this->getAttribute('preview_level') ?? 'sender';

        return in_array($level, ['full', 'sender', 'generic'], true) ? $level : 'sender';
    }
}
