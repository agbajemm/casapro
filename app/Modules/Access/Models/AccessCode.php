<?php

namespace App\Modules\Access\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Time-boxed 6-digit + QR access code (access.md 2.1, SECURITY.md 5). `code`
 * is an encrypted cast and hidden; `code_hash` and `qr_token_hash` are the keyed
 * lookups. The plaintext qr_token exists only at issue time, never at rest.
 */
class AccessCode extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'occupancy_id', 'created_by', 'visitor_id',
        'type', 'purpose', 'code', 'code_hash', 'qr_token_hash',
        'status', 'starts_at', 'ends_at', 'schedule', 'uses', 'max_uses',
    ];

    protected $hidden = ['code', 'code_hash', 'qr_token_hash'];

    protected function casts(): array
    {
        return [
            'code' => 'encrypted',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'schedule' => 'array',
            'uses' => 'integer',
            'max_uses' => 'integer',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    public function isExhausted(): bool
    {
        return $this->max_uses !== null && $this->uses >= $this->max_uses;
    }
}
