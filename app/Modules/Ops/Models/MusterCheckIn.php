<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] A single muster check-in (QR or manual) marking a person/unit safe. */
class MusterCheckIn extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'muster_id', 'unit_id', 'user_id', 'name', 'method', 'safe', 'checked_by', 'checked_at'];

    protected function casts(): array
    {
        return [
            'safe' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }
}
