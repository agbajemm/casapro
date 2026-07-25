<?php

namespace App\Modules\Core\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Console Approvals inbox item (PLAYBOOK 7A).
 *
 * @property int $id
 * @property int $estate_id
 * @property string $action
 * @property string $required_role
 * @property bool $requires_step_up
 * @property string $status
 * @property \Illuminate\Support\Carbon|null $created_at
 */
class Approval extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'automation_run_id', 'action', 'payload', 'required_role',
        'requires_step_up', 'status', 'decided_by', 'decision_note',
        'sla_nudge_at', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'requires_step_up' => 'boolean',
            'sla_nudge_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }
}
