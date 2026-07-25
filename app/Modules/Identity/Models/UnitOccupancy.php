<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] The heart of occupancy history (PLAYBOOK M1). Occupancies close, never delete.
 *
 * @property int $id
 * @property int $estate_id
 * @property int $unit_id
 * @property int|null $user_id
 * @property string $role
 * @property string $status
 */
class UnitOccupancy extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'user_id', 'role',
        'starts_at', 'ends_at', 'status',
        'rent_amount', 'rent_due_day', 'rent_frequency',
        'parent_occupancy_id', 'member_name', 'member_phone', 'relationship',
        'close_reason', 'clearance',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'rent_amount' => 'integer', // kobo
            'clearance' => 'array',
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

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_occupancy_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(self::class, 'parent_occupancy_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /** The default clearance checklist opened when a close is requested. */
    public static function defaultClearance(): array
    {
        return [
            'debts_settled' => ['state' => 'pending'],
            'access_media_returned' => ['state' => 'pending'],
            'deposit_reconciled' => ['state' => 'pending'],
        ];
    }
}
