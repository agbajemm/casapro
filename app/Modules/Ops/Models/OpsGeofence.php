<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Estate geofence perimeter used for server-side clock-in verification. */
class OpsGeofence extends Model
{
    use BelongsToEstate;

    protected $table = 'ops_geofences';

    protected $fillable = ['estate_id', 'center_lat', 'center_lng', 'radius_m'];

    protected function casts(): array
    {
        return [
            'center_lat' => 'float',
            'center_lng' => 'float',
            'radius_m' => 'integer',
        ];
    }
}
