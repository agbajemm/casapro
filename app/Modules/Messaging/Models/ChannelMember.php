<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] M14 channel membership row. role channel_admin|member; muted_until silences
 * everything except a manager @everyone (if the estate override setting allows).
 */
class ChannelMember extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'channel_id', 'user_id', 'role', 'joined_via',
        'muted_until', 'notify_level', 'last_read_message_id',
    ];

    protected function casts(): array
    {
        return [
            'muted_until' => 'datetime',
            'last_read_message_id' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'channel_admin';
    }

    public function isMuted(): bool
    {
        return $this->muted_until !== null && $this->muted_until->isFuture();
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
