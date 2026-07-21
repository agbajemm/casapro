<?php

namespace App\Modules\Amenities\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Amenity reservation (amenities.md). ACTIVE statuses hold a slot; cancelled
 * frees it. qr_token is single-window, minted on confirm.
 */
class Reservation extends Model
{
    use BelongsToEstate;

    /** Statuses that occupy capacity in a slot. */
    public const ACTIVE = ['pending_payment', 'confirmed', 'checked_in'];

    protected $fillable = [
        'estate_id', 'amenity_id', 'unit_id', 'user_id', 'starts_at', 'ends_at',
        'party_size', 'status', 'qr_token', 'checked_in_at', 'cancelled_at',
        'cancel_reason', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'party_size' => 'integer',
            'checked_in_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'meta' => 'array',
        ];
    }

    public function amenity(): BelongsTo
    {
        return $this->belongsTo(Amenity::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ReservationPayment::class);
    }
}
