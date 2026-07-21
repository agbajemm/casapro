<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Poll ballot (community.md). voter_id and unit_id are NULL on anonymous polls so
 * the ballot is unlinkable to a person.
 */
class PollVote extends Model
{
    use BelongsToEstate;

    public const UPDATED_AT = null;

    protected $fillable = [
        'estate_id', 'poll_id', 'option_id', 'voter_id', 'unit_id', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
