<?php

namespace App\Modules\Access\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** [T] Resident vehicle registry (access.md 2.4). */
class Vehicle extends Model
{
    use BelongsToEstate, SoftDeletes;

    protected $fillable = [
        'estate_id', 'unit_id', 'occupancy_id', 'created_by',
        'plate', 'plate_normalized', 'make', 'model', 'colour',
    ];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
