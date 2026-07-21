<?php

namespace App\Modules\Push\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A non-urgent push generated inside a user's quiet-hours window, queued for the
 * morning summary (push.md Section 4). The morning sweep coalesces a user's
 * unreleased items into one summary push and stamps released_at + summary_ref.
 */
class PushHeldItem extends Model
{
    protected $fillable = [
        'user_id', 'estate_id', 'category', 'collapse_key', 'notification_id',
        'title', 'body', 'route', 'payload', 'held_at', 'released_at', 'summary_ref',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'held_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
