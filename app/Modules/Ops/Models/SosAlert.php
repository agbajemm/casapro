<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] SOS alert. Shared with B3 (raise) and owned here for lifecycle. Raiser PII is
 * never surfaced to unauthorized consoles (checklist item 6); presenters redact.
 */
class SosAlert extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'raised_by', 'source', 'unit_id', 'category', 'status',
        'kind', 'lat', 'lng', 'note', 'raised_at',
        'acknowledged_by', 'acknowledged_at', 'resolved_by', 'resolved_at',
        'outcome_note', 'location', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
            'raised_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'meta' => 'array',
        ];
    }
}
