<?php

namespace App\Modules\Amenities\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Loading bay slot reservation (amenities.md).
 */
class LoadingBayReservation extends Model
{
    use BelongsToEstate;

    public const ACTIVE = ['reserved'];

    protected $fillable = [
        'estate_id', 'unit_id', 'user_id', 'bay_label',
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
