<?php

namespace App\Modules\Shortlet\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Digital house-rules acceptance with signature + timestamp (shortlet.md). */
class HouseRuleAcceptance extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'booking_id', 'signature_name', 'house_rules_version', 'ip_address', 'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'house_rules_version' => 'integer',
            'accepted_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
