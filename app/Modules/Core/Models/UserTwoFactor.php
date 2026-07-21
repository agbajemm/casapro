<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-user TOTP state. Secret encrypted at rest; recovery codes hashed
 * (SECURITY.md Section 5).
 */
class UserTwoFactor extends Model
{
    protected $fillable = [
        'user_id', 'secret', 'pending_secret', 'recovery_codes', 'confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'pending_secret' => 'encrypted',
            'recovery_codes' => 'array',
            'confirmed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null && $this->secret !== null;
    }
}
