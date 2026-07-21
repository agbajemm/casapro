<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] NDPR self-service export job (core.md 2.6).
 */
class DataExport extends Model
{
    protected $fillable = ['user_id', 'status', 'archive_path', 'includes', 'expires_at'];

    protected function casts(): array
    {
        return [
            'includes' => 'array',
            'expires_at' => 'datetime',
        ];
    }
}
