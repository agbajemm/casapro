<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] A logged service event against an asset. cost is integer kobo. */
class AssetService extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'asset_id', 'serviced_at', 'performed_by', 'cost', 'notes', 'meta'];

    protected function casts(): array
    {
        return [
            'serviced_at' => 'datetime',
            'cost' => 'integer',
            'meta' => 'array',
        ];
    }
}
