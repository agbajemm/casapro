<?php

namespace App\Modules\Deposits\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] AI Inspection Comparator output (deposits.md). B6 writes findings via the
 * InspectionReports seam; always labeled assistive, never mutates the ledger.
 */
class InspectionReport extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'inspection_id', 'move_in_inspection_id', 'move_out_inspection_id',
        'status', 'model', 'label', 'findings', 'summary', 'generated_by', 'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'findings' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }
}
