<?php

namespace App\Modules\Deliveries\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] One immutable row in the delivery status trail (C5). Append-only: no
 * updated_at, never edited. The trail is the source of truth for dispute answering.
 */
class DeliveryEvent extends Model
{
    use BelongsToEstate;

    public const UPDATED_AT = null;

    protected $fillable = ['estate_id', 'delivery_id', 'type', 'actor_user_id', 'meta'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
