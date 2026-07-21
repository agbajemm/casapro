<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Marketplace report (community.md). Feeds the moderation queue.
 */
class MarketplaceReport extends Model
{
    use BelongsToEstate;

    public const UPDATED_AT = null;

    protected $fillable = [
        'estate_id', 'listing_id', 'reporter_id', 'reason', 'status', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
