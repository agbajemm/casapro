<?php

namespace App\Modules\Core\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Estate automation rule (PLAYBOOK 7A).
 */
class AutomationRule extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'name', 'trigger', 'conditions', 'actions',
        'status', 'is_stock', 'throttle_window', 'last_fired_at',
    ];

    protected function casts(): array
    {
        return [
            'conditions' => 'array',
            'actions' => 'array',
            'is_stock' => 'boolean',
            'last_fired_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
