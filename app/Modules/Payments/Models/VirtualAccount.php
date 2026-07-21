<?php

namespace App\Modules\Payments\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Dedicated virtual account per unit. account_number is an encrypted cast
 * (SECURITY.md 5); only account_number_last4 is exposed beyond the owning unit.
 */
class VirtualAccount extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'provider', 'provider_reference', 'bank_name',
        'account_name', 'account_number', 'account_number_last4', 'active',
    ];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'active' => 'boolean',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function mask(): string
    {
        return '******'.$this->account_number_last4;
    }
}
