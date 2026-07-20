<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] Global table. Platform subscription plans (PLAYBOOK M0).
 */
class Plan extends Model
{
    protected $fillable = ['name', 'slug', 'features', 'ai_daily_token_budget'];

    protected function casts(): array
    {
        return [
            'features' => 'array',
        ];
    }
}
