<?php

namespace App\Modules\Diaspora\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** [T] Camera snapshot slot for an owned unit (diaspora.md). Private disk. */
class OwnerSnapshot extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'unit_id', 'slot', 'path', 'source', 'captured_at', 'created_by',
    ];

    protected function casts(): array
    {
        return ['captured_at' => 'datetime'];
    }

    protected $hidden = ['path'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Identity\Models\Unit::class);
    }
}
