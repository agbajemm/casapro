<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Invoice line item. amount = quantity * unit_price (kobo), server-computed.
 */
class InvoiceItem extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'invoice_id', 'label', 'basis', 'quantity', 'unit_price', 'amount',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'amount' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
