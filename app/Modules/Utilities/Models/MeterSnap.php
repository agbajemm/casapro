<?php

namespace App\Modules\Utilities\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Meter Snap submission. B2 owns the row and the review-queue write; B6 owns
 * the vision model call through the seam. Degrades to a designed disabled state
 * when AI is off (no snap row is created).
 */
class MeterSnap extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'meter_id', 'reading_id', 'image_path', 'status',
        'extracted_value', 'confidence', 'submitted_by', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted_value' => 'decimal:3',
            'confidence' => 'decimal:4',
            'reviewed_at' => 'datetime',
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }
}
