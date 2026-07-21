<?php

namespace App\Modules\Deliveries\Models;

use App\Models\User;
use App\Modules\Access\Models\AccessCode;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] A delivery lifecycle record (deliveries.md, C5). Reuses the M2 access code
 * (purpose delivery) and never opens a barrier on its own: entry always resolves to
 * a resident approval or the resident's own standing drop policy. `courier_phone`
 * and `parcel_snap` are PII purged 180 days after collected/close.
 */
class Delivery extends Model
{
    use BelongsToEstate;

    public const STATUSES = ['expected', 'arrived', 'in_custody', 'out_for_handover', 'collected'];

    protected $fillable = [
        'estate_id', 'unit_id', 'expected_by_user_id', 'logged_by_user_id',
        'access_code_id', 'saved_vendor_id', 'kind', 'status', 'vendor', 'description',
        'courier_name', 'courier_phone', 'perishable', 'drop_preference',
        'hold_requested', 'resolution', 'named_occupancy_id', 'custody_location',
        'parcel_snap', 'proof_photo_path', 'received_occupancy_id', 'received_by_user_id',
        'expected_from', 'expected_to', 'arrived_at', 'custody_at',
        'out_for_handover_at', 'collected_at', 'pii_purged_at',
    ];

    protected function casts(): array
    {
        return [
            'perishable' => 'boolean',
            'hold_requested' => 'boolean',
            'parcel_snap' => 'array',
            'expected_from' => 'datetime',
            'expected_to' => 'datetime',
            'arrived_at' => 'datetime',
            'custody_at' => 'datetime',
            'out_for_handover_at' => 'datetime',
            'collected_at' => 'datetime',
            'pii_purged_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function accessCode(): BelongsTo
    {
        return $this->belongsTo(AccessCode::class);
    }

    public function expectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'expected_by_user_id');
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(DeliveryEvent::class)->orderBy('id');
    }

    /** The furthest lifecycle index reached (for the idempotent status guard). */
    public function statusIndex(): int
    {
        return array_search($this->status, self::STATUSES, true) ?: 0;
    }

    /** Whether the delivery is at or past the given status. */
    public function isAtLeast(string $status): bool
    {
        return $this->statusIndex() >= (array_search($status, self::STATUSES, true) ?: 0);
    }

    public function isCollected(): bool
    {
        return $this->status === 'collected';
    }
}
