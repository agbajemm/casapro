<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Poll has-voted marker (community.md). Kept apart from the ballot so double
 * voting is blocked even when the ballot itself carries no voter reference.
 */
class PollVoter extends Model
{
    use BelongsToEstate;

    public const UPDATED_AT = null;

    protected $fillable = [
        'estate_id', 'poll_id', 'voter_hash', 'user_id', 'unit_id', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
