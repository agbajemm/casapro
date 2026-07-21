<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Payout destination. account_number is an encrypted cast (SECURITY.md 5);
 * only account_number_last4 is ever exposed. scope: estate | unit.
 */
class PayoutAccount extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'scope', 'unit_id', 'bank_code', 'account_name',
        'account_number', 'account_number_last4', 'verified', 'created_by',
    ];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return [
            'account_number' => 'encrypted',
            'verified' => 'boolean',
        ];
    }

    public function mask(): string
    {
        return '******'.$this->account_number_last4;
    }
}
