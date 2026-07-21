<?php

namespace App\Modules\Tours\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Tour request from a prospect (tours.md). Opaque reference only. */
class TourRequest extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'reference', 'name', 'email', 'phone', 'unit_id',
        'preferred_dates', 'message', 'source', 'status', 'slot_id',
        'visit_date', 'visit_window', 'preclearance_ref', 'decline_reason',
    ];

    protected function casts(): array
    {
        return [
            'preferred_dates' => 'array',
            'visit_date' => 'date',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(TourSlot::class, 'slot_id');
    }
}
