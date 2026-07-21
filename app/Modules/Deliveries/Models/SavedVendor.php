<?php

namespace App\Modules\Deliveries\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A resident's recurring courier shortcut (deliveries.md 2.1). NO-TENANT and
 * owner-only: it belongs to the user, not an estate, so it carries across estates.
 * No BelongsToEstate: this deliberately sits in the /me group.
 */
class SavedVendor extends Model
{
    use SoftDeletes;

    protected $fillable = ['user_id', 'label', 'default_preference'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
