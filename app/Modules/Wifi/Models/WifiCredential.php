<?php

namespace App\Modules\Wifi\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] WiFi credential version (wifi.md 2.2, SECURITY.md 5). `password` is an
 * encrypted cast and hidden: never returned in list/card responses, only via the
 * audited reveal endpoint.
 */
class WifiCredential extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'network_id', 'version', 'password', 'status',
        'effective_from', 'effective_to', 'rotation_due_at', 'occupancy_id',
        'expires_at', 'created_by',
    ];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'version' => 'integer',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
            'rotation_due_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(WifiNetwork::class, 'network_id');
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }
}
