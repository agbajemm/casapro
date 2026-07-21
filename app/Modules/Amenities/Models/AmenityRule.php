<?php

namespace App\Modules\Amenities\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Booking rules for an amenity (amenities.md). Money fields are integer kobo.
 */
class AmenityRule extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'amenity_id', 'capacity', 'slot_length_minutes',
        'quiet_from', 'quiet_to', 'open_from', 'open_to',
        'fee_kobo', 'deposit_kobo', 'cancel_notice_minutes', 'partial_refund_percent', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'slot_length_minutes' => 'integer',
            'fee_kobo' => 'integer',
            'deposit_kobo' => 'integer',
            'cancel_notice_minutes' => 'integer',
            'partial_refund_percent' => 'integer',
            'meta' => 'array',
        ];
    }

    public function amenity(): BelongsTo
    {
        return $this->belongsTo(Amenity::class);
    }
}
