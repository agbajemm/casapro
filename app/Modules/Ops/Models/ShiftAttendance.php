<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Clock-in/out attendance row with recorded geofence result. */
class ShiftAttendance extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'shift_id', 'staff_id', 'direction', 'recorded_at', 'lat', 'lng', 'geofence_ok', 'qr_token'];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
            'lat' => 'float',
            'lng' => 'float',
            'geofence_ok' => 'boolean',
        ];
    }
}
