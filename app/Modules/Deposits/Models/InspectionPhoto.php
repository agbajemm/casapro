<?php

namespace App\Modules\Deposits\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Room-by-room inspection photo (deposits.md). Private disk; evidence-grade captured_at. */
class InspectionPhoto extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'inspection_id', 'room', 'path', 'captured_at'];

    protected function casts(): array
    {
        return ['captured_at' => 'datetime'];
    }

    protected $hidden = ['path'];

    public function inspection(): BelongsTo
    {
        return $this->belongsTo(Inspection::class);
    }
}
