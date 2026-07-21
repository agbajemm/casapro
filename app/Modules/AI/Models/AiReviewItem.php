<?php

namespace App\Modules\AI\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Vision-automation review queue row (PLAYBOOK 7A). Confidence-scored,
 * human-confirmed for consequential outcomes.
 */
class AiReviewItem extends Model
{
    use BelongsToEstate;

    public const TYPES = [
        'meter_snap', 'plate_glance', 'id_intake', 'expense_snap',
        'document_intake', 'incident_snap', 'inspection',
    ];

    protected $fillable = [
        'estate_id', 'type', 'status', 'confidence', 'payload',
        'image_ref', 'subject_type', 'subject_id', 'created_by', 'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'confidence' => 'float',
            'payload' => 'array',
        ];
    }
}
