<?php

namespace App\Modules\Core\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * [G] Global table. The tenant root (PLAYBOOK Section 4).
 */
class Estate extends Model
{
    use SoftDeletes;

    protected $fillable = ['slug', 'name', 'type', 'branding', 'settings', 'plan_id', 'status'];

    protected function casts(): array
    {
        return [
            'branding' => 'array',
            'settings' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'estate_user')
            ->withPivot(['role', 'status'])
            ->withTimestamps();
    }
}
