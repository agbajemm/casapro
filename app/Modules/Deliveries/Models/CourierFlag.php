<?php

namespace App\Modules\Deliveries\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Ties a troublesome courier to the M2 watchlist / network flags (C5). Never a
 * parallel screening store: it references the M2 record carrying the due-process
 * note. Surfaces on the manager board, never an automatic barrier action.
 */
class CourierFlag extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'courier_name', 'courier_phone',
        'watchlist_entry_id', 'network_flag_id', 'reason', 'created_by',
    ];
}
