<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Double-entry ledger row (SECURITY.md 9). amount is a positive kobo
 * magnitude; entry_type carries the sign. Written only by services.
 */
class WalletEntry extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'wallet_id', 'entry_type', 'amount', 'reference', 'balance_after', 'meta', 'posted_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_after' => 'integer',
            'meta' => 'array',
            'posted_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
