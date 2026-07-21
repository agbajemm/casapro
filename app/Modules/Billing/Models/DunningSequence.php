<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Dunning ladder step definition. Levels 1 to 2 auto_send; levels 3 to 5
 * require a step-up-gated manager approval (billing.md, SECURITY.md 3).
 */
class DunningSequence extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'name', 'tone_level', 'days_after_due', 'auto_send', 'active',
    ];

    protected function casts(): array
    {
        return [
            'tone_level' => 'integer',
            'days_after_due' => 'integer',
            'auto_send' => 'boolean',
            'active' => 'boolean',
        ];
    }
}
