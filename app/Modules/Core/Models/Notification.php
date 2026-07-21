<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [G] In-app notification row (core.md 3.10). Written through NotificationWriter.
 */
class Notification extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'estate_id', 'category', 'title', 'body', 'deep_link', 'read_at', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
