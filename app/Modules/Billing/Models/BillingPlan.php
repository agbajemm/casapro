<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Service charge plan. basis: fixed | per_sqm | per_unit_type.
 */
class BillingPlan extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'name', 'basis', 'unit_price', 'unit_type', 'active'];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer', // kobo
            'active' => 'boolean',
        ];
    }

    public function cycles(): HasMany
    {
        return $this->hasMany(BillingCycle::class);
    }
}
