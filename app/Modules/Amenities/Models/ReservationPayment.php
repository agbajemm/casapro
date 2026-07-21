<?php

namespace App\Modules\Amenities\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] M8-owned link between a reservation and the M4 money rail (amenities.md).
 */
class ReservationPayment extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'reservation_id', 'payment_id', 'amount', 'purpose', 'status', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'meta' => 'array',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
