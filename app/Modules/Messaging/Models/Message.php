<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] M14 message. Soft delete is a business tombstone (deleted_at set, row kept,
 * body cleared), NOT Eloquent SoftDeletes, so history and moderation survive.
 */
class Message extends Model
{
    use BelongsToEstate;

    public const EDIT_WINDOW_MINUTES = 15;

    protected $fillable = [
        'estate_id', 'channel_id', 'sender_user_id', 'body', 'reply_to_id',
        'kind', 'idempotency_key', 'edited_at', 'deleted_at', 'pinned_at',
    ];

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
            'deleted_at' => 'datetime',
            'pinned_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    public function isPinned(): bool
    {
        return $this->pinned_at !== null;
    }

    public function withinEditWindow(): bool
    {
        return $this->created_at !== null
            && $this->created_at->copy()->addMinutes(self::EDIT_WINDOW_MINUTES)->isFuture();
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(Message::class, 'reply_to_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(MessageAttachment::class);
    }

    public function mentions(): HasMany
    {
        return $this->hasMany(MessageMention::class);
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(MessageReaction::class);
    }
}
