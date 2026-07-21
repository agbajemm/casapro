<?php

namespace App\Modules\Access\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Optional visitor profile for an access code (access.md 2.1). */
class Visitor extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'created_by', 'name', 'phone', 'photo_path',
    ];
}
