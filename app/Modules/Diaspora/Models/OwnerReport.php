<?php

namespace App\Modules\Diaspora\Models;

use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Monthly Owner Report (diaspora.md M12). Verdict-first; FX rate immutably
 * stamped per report so the USD projection never drifts. Stored money is kobo.
 */
class OwnerReport extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'owner_user_id', 'period', 'verdict_state',
        'headline', 'verdict_line', 'kpi_strip', 'narrative', 'needs_attention',
        'evidence', 'fx', 'generated_by', 'label', 'delivery', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'kpi_strip' => 'array',
            'needs_attention' => 'array',
            'evidence' => 'array',
            'fx' => 'array',
            'delivery' => 'array',
            'issued_at' => 'datetime',
        ];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
