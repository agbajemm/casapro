<?php

namespace App\Modules\Utilities\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Meter reading. consumption is derived server-side from the previous
 * reading. Resident-submitted readings are flagged for review before they drive
 * billing or vending (SEC-P2-15).
 */
class MeterReading extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'meter_id', 'value', 'consumption', 'source',
        'flagged_for_review', 'recorded_by', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:3',
            'consumption' => 'decimal:3',
            'flagged_for_review' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }
}
