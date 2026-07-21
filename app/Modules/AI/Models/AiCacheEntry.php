<?php

namespace App\Modules\AI\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] App-layer AI cache row (PLAYBOOK 7B.6).
 */
class AiCacheEntry extends Model
{
    use BelongsToEstate;

    protected $table = 'ai_cache';

    protected $fillable = [
        'estate_id', 'cache_key', 'model', 'prompt_version',
        'value', 'bypass', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'bypass' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }
}
