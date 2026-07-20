<?php

namespace App\Modules\Identity\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * [T] Tenant table (PLAYBOOK Section 5, B1).
 */
class Building extends Model
{
    use BelongsToEstate, SoftDeletes;

    protected $fillable = ['estate_id', 'name', 'label'];

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }
}
