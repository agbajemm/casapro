<?php

namespace App\Modules\Deposits\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Deposit refund (transfer or manual mark), step-up gated (deposits.md). */
class DepositRefund extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'deposit_id', 'method', 'amount_kobo', 'payout_account_id',
        'refund_reference', 'note', 'status', 'approved_by', 'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'refunded_at' => 'datetime',
        ];
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }
}
