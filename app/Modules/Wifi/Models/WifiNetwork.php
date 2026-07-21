<?php

namespace App\Modules\Wifi\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** [T] WiFi network (wifi.md 2.1). instructions_html is sanitized on write. */
class WifiNetwork extends Model
{
    use BelongsToEstate, SoftDeletes;

    protected $fillable = [
        'estate_id', 'scope', 'scope_id', 'ssid', 'security_type', 'band',
        'instructions_html', 'isp_contact', 'sharing_rule', 'created_by',
        'rotation_interval_days', 'rotation_reminder_lead_days', 'rotation_due_at',
    ];

    protected function casts(): array
    {
        return [
            'isp_contact' => 'array',
            'rotation_due_at' => 'datetime',
        ];
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(WifiCredential::class, 'network_id');
    }

    public function activeCredential(): ?WifiCredential
    {
        return $this->credentials()->where('status', 'active')->latest('version')->first();
    }

    public function isShareable(): bool
    {
        return $this->sharing_rule === 'guest' && $this->scope !== 'unit';
    }
}
