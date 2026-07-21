<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] Maintenance ticket (ops.md). Status walks open -> in_progress -> resolved ->
 * closed; illegal transitions are rejected by the controller state machine.
 */
class Ticket extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'reference', 'reported_by', 'unit_id', 'category', 'priority',
        'title', 'description', 'status', 'assigned_staff_id', 'assigned_vendor_id',
        'respond_by', 'resolve_by', 'breached', 'rating_stars', 'rating_note',
        'rated_at', 'closed_at', 'sos_alert_id', 'photos', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'breached' => 'boolean',
            'rating_stars' => 'integer',
            'respond_by' => 'datetime',
            'resolve_by' => 'datetime',
            'rated_at' => 'datetime',
            'closed_at' => 'datetime',
            'photos' => 'array',
            'meta' => 'array',
        ];
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }
}
