<?php

namespace App\Modules\Core\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

/**
 * Extends the Sanctum token with the server-side step-up window and impersonation
 * attribution columns (SECURITY.md Section 3). Registered via
 * Sanctum::usePersonalAccessTokenModel() in the Core module api.php.
 */
class PersonalAccessToken extends SanctumToken
{
    protected $fillable = [
        'name', 'token', 'abilities', 'expires_at',
        'stepped_up_until', 'impersonated_by', 'acting_estate_id', 'last_ip',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'json',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'stepped_up_until' => 'datetime',
        ];
    }

    public function isSteppedUp(): bool
    {
        return $this->stepped_up_until !== null && $this->stepped_up_until->isFuture();
    }

    public function isImpersonation(): bool
    {
        return $this->impersonated_by !== null;
    }
}
