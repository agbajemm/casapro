<?php

namespace App\Modules\Amenities\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * [T] Bookable amenity (amenities.md). One rule row governs capacity, slot length,
 * quiet hours, fee and deposit.
 */
class Amenity extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'name', 'kind', 'description', 'location', 'status', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
        ];
    }

    public function rule(): HasOne
    {
        return $this->hasOne(AmenityRule::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }
}
