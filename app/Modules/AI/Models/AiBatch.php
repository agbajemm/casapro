<?php

namespace App\Modules\AI\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] BatchDispatcher bookkeeping (PLAYBOOK 7B.2). Not tenant-scoped: a single
 * batch may span estates, and estate_id is carried per custom_id in the map.
 */
class AiBatch extends Model
{
    protected $fillable = [
        'estate_id', 'provider_batch_id', 'surface', 'status',
        'request_count', 'custom_id_map',
    ];

    protected function casts(): array
    {
        return [
            'custom_id_map' => 'array',
            'request_count' => 'integer',
        ];
    }
}
