<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Poll option (community.md). votes_count is the live denormalized tally.
 */
class PollOption extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'poll_id', 'label', 'position', 'votes_count',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'votes_count' => 'integer',
        ];
    }
}
