<?php

namespace App\Modules\Deposits\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Itemized deposit deduction with photo evidence (deposits.md). Kobo. */
class DepositDeduction extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'deposit_id', 'inspection_id', 'reason', 'amount_kobo', 'evidence', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'evidence' => 'array',
        ];
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }
}
