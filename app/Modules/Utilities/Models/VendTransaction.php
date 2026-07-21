<?php

namespace App\Modules\Utilities\Models;

use App\Modules\Payments\Models\Payment;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Prepaid vend transaction. amount is integer kobo and server-priced. token
 * is the STS vend token from the VendingDriver.
 */
class VendTransaction extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'meter_id', 'payment_id', 'user_id', 'reference',
        'channel', 'amount', 'units', 'token', 'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'units' => 'decimal:3',
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
