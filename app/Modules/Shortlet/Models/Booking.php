<?php

namespace App\Modules\Shortlet\Models;

use App\Models\User;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** [T] Shortlet booking (shortlet.md M10). All money integer kobo. */
class Booking extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'listing_id', 'unit_id', 'occupancy_id', 'stayer_user_id',
        'stayer_name', 'stayer_email', 'stayer_phone', 'check_in', 'check_out',
        'nights', 'guests', 'nightly_rate_kobo', 'subtotal_kobo',
        'levy_per_night_kobo', 'levy_total_kobo', 'status', 'verification_state',
        'direct_link_token', 'stayer_secrets', 'checked_in_at', 'checked_out_at', 'cancel_reason', 'created_by',
    ];

    protected $hidden = ['stayer_secrets', 'direct_link_token'];

    protected function casts(): array
    {
        return [
            'check_in' => 'date',
            'check_out' => 'date',
            'nights' => 'integer',
            'guests' => 'integer',
            'nightly_rate_kobo' => 'integer',
            'subtotal_kobo' => 'integer',
            'levy_per_night_kobo' => 'integer',
            'levy_total_kobo' => 'integer',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'stayer_secrets' => 'encrypted:array',
        ];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(ShortletListing::class, 'listing_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function occupancy(): BelongsTo
    {
        return $this->belongsTo(UnitOccupancy::class, 'occupancy_id');
    }

    public function stayer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'stayer_user_id');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(StayerProfile::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(BookingCredential::class);
    }

    public function houseRuleAcceptances(): HasMany
    {
        return $this->hasMany(HouseRuleAcceptance::class);
    }

    public function isCheckedIn(): bool
    {
        return $this->status === 'checked_in';
    }
}
