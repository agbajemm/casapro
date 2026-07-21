<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] Remembered login fingerprint for new-device detection (core.md 2.2).
 */
class KnownDevice extends Model
{
    protected $fillable = ['user_id', 'fingerprint', 'device_name', 'ip', 'last_seen_at'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }
}
