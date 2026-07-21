<?php

namespace App\Modules\Shortlet\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Nightly rate + availability per listing per date (shortlet.md M10). */
class RateCalendar extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'listing_id', 'date', 'nightly_rate_kobo', 'available', 'min_nights',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'nightly_rate_kobo' => 'integer',
            'available' => 'boolean',
            'min_nights' => 'integer',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(ShortletListing::class, 'listing_id');
    }
}
