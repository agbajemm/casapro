<?php

namespace App\Modules\Shortlet\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Composed provisioning reference for a booking credential (shortlet.md).
 * No plaintext gate code or WiFi password is ever stored here; only the owning
 * module reference and non-secret meta (reveal boundary, SEC-P2-11).
 */
class BookingCredential extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'booking_id', 'kind', 'status', 'reference', 'meta', 'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'revoked_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
