<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Per-user base notification preferences (core.md 3.9).
 */
class NotificationPreference extends Model
{
    protected $fillable = ['user_id', 'estate_id', 'channels', 'categories', 'quiet_hours'];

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
        ];
    }
}
