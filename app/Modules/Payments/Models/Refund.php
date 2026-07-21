<?php

namespace App\Modules\Payments\Models;

use App\Modules\Billing\Models\PayoutAccount;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Refund against a payment. Behind approval gate plus step-up (SECURITY.md 3).
 * amount is integer kobo.
 */
class Refund extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'payment_id', 'payout_account_id', 'amount', 'reason',
        'status', 'provider_reference', 'approved_by', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function payoutAccount(): BelongsTo
    {
        return $this->belongsTo(PayoutAccount::class);
    }
}
