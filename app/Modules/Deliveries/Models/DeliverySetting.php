<?php

namespace App\Modules\Deliveries\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Per-estate delivery settings (deliveries.md 3.7). `auto_release_to_staff` is a
 * per-resident standing-policy surface, never a guard default.
 */
class DeliverySetting extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'custody_enabled', 'food_priority_window_minutes',
        'auto_release_to_staff', 'locker_mode',
    ];

    protected function casts(): array
    {
        return [
            'custody_enabled' => 'boolean',
            'food_priority_window_minutes' => 'integer',
            'auto_release_to_staff' => 'array',
        ];
    }

    /** @return array<string,mixed> */
    public static function defaults(): array
    {
        return [
            'custody_enabled' => true,
            'food_priority_window_minutes' => 45,
            'auto_release_to_staff' => ['enabled' => false, 'occupancy_ids' => []],
            'locker_mode' => 'disabled',
        ];
    }
}
