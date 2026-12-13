<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] M14 report. Feeds the moderation queue.
 */
class MessageReport extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'message_id', 'reporter_id', 'reason',
        'status', 'resolved_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }
}
