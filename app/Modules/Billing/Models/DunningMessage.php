<?php

namespace App\Modules\Billing\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Dunning draft against an overdue invoice. B6 writes drafts via the
 * DunningDraftService seam; B2 owns approve/send. status: draft | approved |
 * sent | rejected. source: ai | manual.
 */
class DunningMessage extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'invoice_id', 'dunning_sequence_id', 'tone_level', 'channel',
        'subject', 'body', 'status', 'source', 'approved_by', 'approved_at', 'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'tone_level' => 'integer',
            'approved_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function requiresStepUp(): bool
    {
        return $this->tone_level >= 3;
    }
}
