<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * [T] Vault document (community.md). scope estate|unit. Served via short-TTL signed
 * URLs; per-unit docs are visible only to that unit's active occupants.
 */
class Document extends Model
{
    use BelongsToEstate;
    use SoftDeletes;

    protected $fillable = [
        'estate_id', 'uploaded_by', 'scope', 'unit_id', 'name',
        'stored_path', 'mime', 'size_bytes',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }
}
