<?php

namespace App\Modules\Wifi\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Reveal audit row (wifi.md 2.4, checklist 9). */
class WifiCredentialView extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'credential_id', 'network_id', 'viewer_id',
        'scope', 'stepped_up', 'revealed_at',
    ];

    protected function casts(): array
    {
        return [
            'stepped_up' => 'boolean',
            'revealed_at' => 'datetime',
        ];
    }

    public function viewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }

    public function credential(): BelongsTo
    {
        return $this->belongsTo(WifiCredential::class, 'credential_id');
    }
}
