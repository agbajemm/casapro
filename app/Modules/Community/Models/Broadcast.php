<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Broadcast (community.md). Walks draft -> sent under a row lock; the fan-out
 * lands in broadcast_deliveries.
 */
class Broadcast extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'created_by', 'title', 'body', 'segment', 'status',
        'recipient_count', 'sent_at', 'sent_by',
    ];

    protected function casts(): array
    {
        return [
            'segment' => 'array',
            'recipient_count' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(BroadcastDelivery::class);
    }
}
