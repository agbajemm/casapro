<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] NDPR anonymize-not-delete request (core.md 2.6, 2.7).
 */
class DeletionRequest extends Model
{
    protected $fillable = [
        'user_id', 'estate_id', 'status', 'pseudonym', 'handled_by', 'handled_at',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }
}
