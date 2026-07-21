<?php

namespace App\Modules\Access\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Per-estate watchlist entry (access.md 2.5). */
class WatchlistEntry extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'created_by', 'subject_type', 'name', 'plate_normalized',
        'phone', 'reason', 'due_process_note', 'categories', 'network_flag_id',
    ];

    protected function casts(): array
    {
        return [
            'categories' => 'array',
        ];
    }
}
