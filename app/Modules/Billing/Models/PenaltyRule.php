<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Penalty rule config. basis: percent (rate_bps) | flat (flat_amount kobo).
 */
class PenaltyRule extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'name', 'basis', 'rate_bps', 'flat_amount', 'grace_days', 'active',
    ];

    protected function casts(): array
    {
        return [
            'rate_bps' => 'integer',
            'flat_amount' => 'integer',
            'grace_days' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** Penalty in kobo for a given overdue balance (kobo), computed server-side. */
    public function penaltyFor(int $balanceKobo): int
    {
        if ($balanceKobo <= 0) {
            return 0;
        }

        return $this->basis === 'flat'
            ? (int) $this->flat_amount
            : intdiv($balanceKobo * (int) $this->rate_bps, 10000);
    }
}
