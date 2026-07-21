<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [G] FCM device registry (core.md 2.3).
 */
class UserDevice extends Model
{
    protected $fillable = [
        'user_id', 'fcm_token', 'device_install_id', 'platform', 'model', 'app_version', 'last_seen_at',
    ];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
