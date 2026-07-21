<?php

namespace App\Modules\Utilities\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Meter registry per unit. type: power | water | diesel | gas. balance,
 * low_balance_kobo, tariff_kobo are integer kobo.
 */
class Meter extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'type', 'serial', 'meter_number', 'label',
        'status', 'tariff_kobo', 'balance', 'low_balance_kobo',
    ];

    protected function casts(): array
    {
        return [
            'tariff_kobo' => 'integer',
            'balance' => 'integer',
            'low_balance_kobo' => 'integer',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function vends(): HasMany
    {
        return $this->hasMany(VendTransaction::class);
    }

    public function latestReading(): ?MeterReading
    {
        return $this->readings()->orderByDesc('read_at')->first();
    }

    public function isLowBalance(): bool
    {
        return $this->low_balance_kobo > 0 && $this->balance <= $this->low_balance_kobo;
    }
}
