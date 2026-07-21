<?php

namespace App\Modules\Tours\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Schedulable tour slot (tours.md). */
class TourSlot extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'date', 'window', 'capacity', 'active'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'capacity' => 'integer',
            'active' => 'boolean',
        ];
    }
}
