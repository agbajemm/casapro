<?php

namespace App\Models;

use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\UnitOccupancy;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * [G] Global identity (PLAYBOOK Section 4.5): one account, many estates.
 * Users connect to estates only through estate_user rows and unit_occupancies.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'avatar_path',
        'locale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function estates(): BelongsToMany
    {
        return $this->belongsToMany(Estate::class, 'estate_user')
            ->withPivot(['role', 'status'])
            ->withTimestamps();
    }

    public function occupancies(): HasMany
    {
        // HQ-style unscoped read is intentional here: a user's occupancies span estates.
        return $this->hasMany(UnitOccupancy::class)->withoutGlobalScope('estate');
    }

    /** Active membership check used by ResolveEstate (PLAYBOOK 4.3). */
    public function belongsToEstate(int $estateId): bool
    {
        return $this->estates()
            ->wherePivot('status', 'active')
            ->where('estates.id', $estateId)
            ->exists();
    }
}
