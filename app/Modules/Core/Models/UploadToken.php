<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] Two-step upload token (core.md 3.11).
 */
class UploadToken extends Model
{
    protected $fillable = [
        'token', 'user_id', 'estate_id', 'scope', 'claimed_mime',
        'max_bytes', 'stored_path', 'consumed_at', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'consumed_at' => 'datetime',
            'expires_at' => 'datetime',
            'max_bytes' => 'integer',
        ];
    }

    public function isUsable(string $scope): bool
    {
        return $this->consumed_at === null
            && $this->expires_at->isFuture()
            && $this->scope === $scope;
    }
}
