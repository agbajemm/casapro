<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] One broadcast delivery per recipient per channel (community.md).
 */
class BroadcastDelivery extends Model
{
    use BelongsToEstate;

    public const UPDATED_AT = null;

    protected $fillable = [
        'estate_id', 'broadcast_id', 'user_id', 'channel', 'status', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
