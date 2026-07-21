<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Resident pledge against a levy. amount is integer kobo.
 */
class LevyPledge extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'levy_id', 'unit_id', 'user_id', 'amount', 'status', 'pledged_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'pledged_at' => 'datetime',
        ];
    }

    public function levy(): BelongsTo
    {
        return $this->belongsTo(Levy::class);
    }
}
