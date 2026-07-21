<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] M14 structured mention. Either a specific mentioned_user_id (co-member
 * validated) or is_everyone (channel_admin gated). Never text-parsed.
 */
class MessageMention extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'message_id', 'mentioned_user_id', 'is_everyone'];

    protected function casts(): array
    {
        return [
            'is_everyone' => 'boolean',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentioned_user_id');
    }
}
