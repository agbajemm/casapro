<?php

namespace App\Modules\Deposits\Models;

use App\Modules\Shortlet\Models\Booking;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** [T] Move-in / move-out inspection (deposits.md M11). */
class Inspection extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'occupancy_id', 'booking_id', 'unit_id', 'kind', 'status', 'completed_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(InspectionPhoto::class);
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(InspectionReport::class, 'id', 'inspection_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
