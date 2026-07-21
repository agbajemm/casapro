<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** [T] Operations staff profile. Object access is role-gated (checklist item 5). */
class StaffProfile extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'user_id', 'name', 'role', 'phone', 'employment_type', 'active', 'meta'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'staff_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ShiftAttendance::class, 'staff_id');
    }
}
