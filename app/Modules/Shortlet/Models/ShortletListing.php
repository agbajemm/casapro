<?php

namespace App\Modules\Shortlet\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** [T] Per-unit shortlet listing (shortlet.md M10). base_rate_kobo is kobo. */
class ShortletListing extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'title', 'description', 'base_rate_kobo',
        'min_nights', 'house_rules', 'house_rules_version', 'status',
        'rejection_reason', 'submitted_at', 'approved_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'base_rate_kobo' => 'integer',
            'min_nights' => 'integer',
            'house_rules_version' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function rates(): HasMany
    {
        return $this->hasMany(RateCalendar::class, 'listing_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'listing_id');
    }
}
