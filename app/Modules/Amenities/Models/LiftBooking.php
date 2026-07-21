<?php

namespace App\Modules\Amenities\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Service-lift booking for a high-rise move (amenities.md).
 */
class LiftBooking extends Model
{
    use BelongsToEstate;

    public const ACTIVE = ['confirmed'];

    protected $fillable = [
        'estate_id', 'unit_id', 'user_id', 'lift_ref', 'move_type',
        'starts_at', 'ends_at', 'status', 'cancelled_at', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'meta' => 'array',
        ];
    }
}
