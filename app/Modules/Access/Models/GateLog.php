<?php

namespace App\Modules\Access\Models;

use App\Models\User;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Gate event log: verified code, walk-in, plate, exit (access.md 2.3). */
class GateLog extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'access_code_id', 'visitor_id', 'verified_by',
        'direction', 'type', 'verdict', 'reason', 'visitor_name', 'gate',
        'photo_path', 'flag', 'entered_at', 'exited_at',
    ];

    protected function casts(): array
    {
        return [
            'flag' => 'array',
            'entered_at' => 'datetime',
            'exited_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
