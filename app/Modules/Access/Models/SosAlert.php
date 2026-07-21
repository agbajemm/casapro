<?php

namespace App\Modules\Access\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Panic / SOS alert (access.md 2.6). Shared with M6 Operations. */
class SosAlert extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'raised_by', 'unit_id', 'kind', 'lat', 'lng',
        'note', 'status', 'raised_at', 'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'float',
            'lng' => 'float',
            'raised_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }
}
