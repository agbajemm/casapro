<?php

namespace App\Modules\Payments\Models;

use App\Modules\Billing\Models\Invoice;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Payment attempt and reconciled outcome. amount is integer kobo, computed
 * server-side from the invoice (billing.md).
 */
class Payment extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'invoice_id', 'user_id', 'reference', 'provider',
        'provider_reference', 'channel', 'amount', 'amount_refunded', 'status',
        'authorization_url', 'purpose', 'meta', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'amount_refunded' => 'integer',
            'meta' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function refundableAmount(): int
    {
        return max(0, (int) $this->amount - (int) $this->amount_refunded);
    }
}
