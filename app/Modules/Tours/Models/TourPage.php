<?php

namespace App\Modules\Tours\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Public estate tour page config (tours.md M13). */
class TourPage extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'published', 'blurb', 'gallery', 'amenities',
        'virtual_tours', 'contact', 'concierge_enabled',
    ];

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'gallery' => 'array',
            'amenities' => 'array',
            'virtual_tours' => 'array',
            'contact' => 'array',
            'concierge_enabled' => 'boolean',
        ];
    }
}
