<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] M14 reaction. Fixed v1 emoji set; unique per (message, user, emoji).
 */
class MessageReaction extends Model
{
    use BelongsToEstate;

    /** The frozen v1 set (messaging.md Section 2). */
    public const EMOJI = ['thumbs_up', 'heart', 'clap', 'laugh', 'sad', 'fire'];

    protected $fillable = ['estate_id', 'message_id', 'user_id', 'emoji'];

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
