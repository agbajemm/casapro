<?php

namespace App\Modules\Tours\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Unit marked available for tours with a public asking figure (tours.md). */
class TourUnitAvailability extends Model
{
    use BelongsToEstate;

    protected $table = 'tour_unit_availability';

    protected $fillable = [
        'estate_id', 'unit_id', 'available', 'asking_rent_kobo', 'asking_period',
    ];

    protected function casts(): array
    {
        return [
            'available' => 'boolean',
            'asking_rent_kobo' => 'integer',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
