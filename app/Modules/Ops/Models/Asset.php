<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** [T] Registered asset (lift, genset, pump, fire panel, HVAC). Soft deleted. */
class Asset extends Model
{
    use BelongsToEstate;
    use SoftDeletes;

    protected $fillable = [
        'estate_id', 'name', 'category', 'serial', 'location',
        'warranty_expires_at', 'status', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'warranty_expires_at' => 'date',
            'meta' => 'array',
        ];
    }

    public function services(): HasMany
    {
        return $this->hasMany(AssetService::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(MaintenanceSchedule::class);
    }
}
