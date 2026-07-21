<?php

namespace App\Modules\Identity\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Resident invitation (identity.md 2.4). Raw token never stored or re-exposed.
 */
class Invitation extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'occupancy_id', 'unit_id', 'email', 'name', 'role',
        'token_hash', 'status', 'invited_by', 'accepted_user_id',
        'expires_at', 'accepted_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function isRedeemable(): bool
    {
        return $this->status === 'pending' && $this->expires_at->isFuture();
    }
}
