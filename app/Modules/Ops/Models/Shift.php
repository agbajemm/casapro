<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** [T] Roster slot for a staff member. */
class Shift extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'staff_id', 'starts_at', 'ends_at', 'location', 'qr_token', 'status'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ShiftAttendance::class);
    }
}
