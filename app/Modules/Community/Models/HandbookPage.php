<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/**
 * [T] Estate handbook page (community.md). Addressed by slug; sanitized rich text.
 */
class HandbookPage extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'slug', 'title', 'body', 'updated_by',
    ];
}
