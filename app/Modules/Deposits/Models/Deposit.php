<?php

namespace App\Modules\Deposits\Models;

use App\Modules\Identity\Models\UnitOccupancy;
use App\Modules\Shortlet\Models\Booking;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Refundable deposit ledger (deposits.md M11). Invariant:
 * collected = held = deducted + refunded + balance, no negative holds. Kobo.
 */
class Deposit extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'occupancy_id', 'booking_id', 'status', 'currency',
        'required_kobo', 'collected_kobo', 'held_kobo', 'deducted_kobo',
        'refunded_kobo', 'payment_reference', 'created_by',
        'collected_at', 'held_at', 'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'required_kobo' => 'integer',
            'collected_kobo' => 'integer',
            'held_kobo' => 'integer',
            'deducted_kobo' => 'integer',
            'refunded_kobo' => 'integer',
            'collected_at' => 'datetime',
            'held_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(DepositDeduction::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(DepositRefund::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(DepositDispute::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function occupancy(): BelongsTo
    {
        return $this->belongsTo(UnitOccupancy::class, 'occupancy_id');
    }

    /** Refundable balance = held - deducted - refunded, floored at zero. */
    public function refundableKobo(): int
    {
        return max(0, (int) $this->held_kobo - (int) $this->deducted_kobo - (int) $this->refunded_kobo);
    }
}
