<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] One-off levy with a fundraising target. target_amount is integer kobo.
 */
class Levy extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'name', 'description', 'target_amount', 'due_on', 'status'];

    protected function casts(): array
    {
        return [
            'target_amount' => 'integer',
            'due_on' => 'date',
        ];
    }

    public function pledges(): HasMany
    {
        return $this->hasMany(LevyPledge::class);
    }
}
