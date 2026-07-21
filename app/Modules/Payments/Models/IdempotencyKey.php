<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] Idempotency store (SECURITY.md 8). key_hash is unique; a replay returns the
 * stored response, a same-key different-body request is a 409.
 */
class IdempotencyKey extends Model
{
    protected $fillable = [
        'key_hash', 'user_id', 'route', 'request_hash',
        'response_status', 'response_body', 'locked_at',
    ];

    protected function casts(): array
    {
        return [
            'response_body' => 'array',
            'response_status' => 'integer',
            'locked_at' => 'datetime',
        ];
    }
}
