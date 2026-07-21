<?php

namespace App\Modules\Deposits\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Dispute note on a deposit; both sides post (deposits.md). */
class DepositDispute extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'deposit_id', 'author_id', 'side', 'body'];

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(Deposit::class);
    }
}
