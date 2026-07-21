<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** [T] Evacuation muster with a live safe/unaccounted roll. */
class Muster extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'started_by', 'title', 'status', 'started_at', 'ended_at', 'expected_count', 'meta'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'expected_count' => 'integer',
            'meta' => 'array',
        ];
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(MusterCheckIn::class);
    }
}
