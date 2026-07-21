<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Preventive maintenance schedule for an asset (cadence + next_due_at). */
class MaintenanceSchedule extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'asset_id', 'cadence', 'next_due_at', 'last_done_at', 'status'];

    protected function casts(): array
    {
        return [
            'next_due_at' => 'datetime',
            'last_done_at' => 'datetime',
        ];
    }
}
