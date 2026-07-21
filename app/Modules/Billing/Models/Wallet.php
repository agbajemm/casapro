<?php

namespace App\Modules\Billing\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Per-unit wallet. balance mirrors the double-entry ledger; hold is never
 * negative (SECURITY.md 9). All integer kobo.
 */
class Wallet extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'unit_id', 'balance', 'hold'];

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'hold' => 'integer',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(WalletEntry::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
