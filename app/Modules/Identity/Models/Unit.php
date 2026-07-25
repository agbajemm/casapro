<?php

namespace App\Modules\Identity\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * [T] Tenant table (PLAYBOOK Section 5, B1).
 *
 * @property int $id
 * @property int $estate_id
 * @property int|null $building_id
 * @property string|null $block
 * @property string $label
 * @property string|null $floor
 * @property string|null $type
 * @property-read \Illuminate\Database\Eloquent\Collection<int, UnitOccupancy> $activeOccupancies
 */
class Unit extends Model
{
    use BelongsToEstate, SoftDeletes;

    protected $fillable = ['estate_id', 'building_id', 'block', 'label', 'floor', 'type', 'sqm'];

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function occupancies(): HasMany
    {
        return $this->hasMany(UnitOccupancy::class);
    }

    public function activeOccupancies(): HasMany
    {
        return $this->occupancies()->where('status', 'active');
    }
}
