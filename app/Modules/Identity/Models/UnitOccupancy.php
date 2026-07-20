<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] The heart of occupancy history (PLAYBOOK M1). Occupancies close, never delete.
 */
class UnitOccupancy extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'user_id', 'role',
        'starts_at', 'ends_at', 'status',
        'rent_amount', 'rent_due_day', 'rent_frequency',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'rent_amount' => 'integer', // kobo
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
