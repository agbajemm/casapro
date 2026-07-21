<?php

namespace App\Modules\Core\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Full audit of every automation firing (PLAYBOOK 7A). actor "system".
 */
class AutomationRun extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'automation_rule_id', 'trigger', 'trigger_snapshot',
        'actions_executed', 'outcome', 'actor',
    ];

    protected function casts(): array
    {
        return [
            'trigger_snapshot' => 'array',
            'actions_executed' => 'array',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'automation_rule_id');
    }
}
