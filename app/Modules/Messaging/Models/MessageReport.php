<?php

namespace App\Modules\Messaging\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] M14 report. Feeds the moderation queue; ai_triage is the degradable
 * fast-tier classification (category, severity hint).
 */
class MessageReport extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'message_id', 'reporter_id', 'reason',
        'ai_triage', 'status', 'resolved_by', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'ai_triage' => 'array',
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
