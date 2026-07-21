<?php

namespace App\Modules\Access\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] Global cross-estate network flag (access.md 2.5, GLOBAL_TABLES.md).
 * Deliberately OFF the BelongsToEstate trait: it is estate-agnostic so screening
 * can surface a flag another estate shared. Advisory only (SEC-P2-12).
 */
class NetworkFlag extends Model
{
    protected $fillable = [
        'public_id', 'shared_by_estate_id', 'created_by', 'subject_type',
        'name', 'plate_normalized', 'phone', 'categories', 'due_process_note',
    ];

    protected function casts(): array
    {
        return [
            'categories' => 'array',
        ];
    }
}
