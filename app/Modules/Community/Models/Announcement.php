<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Announcement (community.md). Manager-posted, sanitized rich text body.
 */
class Announcement extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'posted_by', 'title', 'body', 'pinned', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'pinned' => 'boolean',
            'published_at' => 'datetime',
        ];
    }
}
