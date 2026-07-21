<?php

namespace App\Modules\Badge\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Verifiable resident badge (badge.md, SECURITY.md 5, 8A.2). `token_seed` is
 * the per-badge HMAC key (encrypted, hidden). The current token is derived, never
 * stored plaintext; only its lookup hash is persisted. Clearing the seed and both
 * hashes on occupancy close makes every past token fail instantly.
 */
class Badge extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'occupancy_id', 'user_id', 'photo_path', 'token_seed',
        'token_hash', 'prev_token_hash', 'status', 'issued_at', 'rotated_at',
        'token_rotates_at',
    ];

    protected $hidden = ['token_seed', 'token_hash', 'prev_token_hash'];

    protected function casts(): array
    {
        return [
            'token_seed' => 'encrypted',
            'issued_at' => 'datetime',
            'rotated_at' => 'datetime',
            'token_rotates_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'ACTIVE' && $this->token_seed !== null;
    }
}
