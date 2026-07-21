<?php

namespace App\Modules\Identity\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Move-in / move-out checklist flow (identity.md 2.3).
 */
class MoveFlow extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'occupancy_id', 'type', 'steps', 'status', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function occupancy(): BelongsTo
    {
        return $this->belongsTo(UnitOccupancy::class, 'occupancy_id');
    }

    public function progress(): float
    {
        $steps = $this->steps ?? [];
        if (empty($steps)) {
            return 0.0;
        }
        $done = collect($steps)->where('state', 'done')->count();

        return round($done / count($steps), 2);
    }
}
