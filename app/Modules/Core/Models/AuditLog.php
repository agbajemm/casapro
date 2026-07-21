<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [T] Append-only audit row (SECURITY.md Section 11). Never updated or deleted by
 * the app: writes go only through App\Modules\Core\Services\AuditWriter. No
 * BelongsToEstate trait because HQ actions carry a null estate_id and the writer
 * sets estate_id explicitly.
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
