<?php

namespace App\Modules\Shortlet\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Stayer identity capture (shortlet.md M10). id_number is encrypted at rest
 * (SECURITY.md 5); media on a private disk, purged 90 days after verification.
 */
class StayerProfile extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'booking_id', 'id_type', 'id_number', 'id_media_path',
        'selfie_media_path', 'verification_state', 'driver', 'driver_reference',
        'verified_by', 'verified_at', 'media_purge_after',
    ];

    protected function casts(): array
    {
        return [
            'id_number' => 'encrypted',
            'verified_at' => 'datetime',
            'media_purge_after' => 'datetime',
        ];
    }

    protected $hidden = ['id_number', 'id_media_path', 'selfie_media_path'];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
