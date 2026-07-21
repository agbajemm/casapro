<?php

namespace App\Modules\Community\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * [T] Marketplace listing (community.md). description is sanitized rich text. Only
 * approved listings are visible to residents; moderation hides or removes.
 */
class MarketplaceListing extends Model
{
    use BelongsToEstate;
    use SoftDeletes;

    protected $fillable = [
        'estate_id', 'seller_id', 'title', 'category', 'description',
        'price_kobo', 'photos', 'status', 'reports_count',
    ];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'price_kobo' => 'integer',
            'reports_count' => 'integer',
        ];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(MarketplaceReport::class, 'listing_id');
    }

    /** Approved and not soft-deleted: the only state residents see. */
    public function isVisibleToResidents(): bool
    {
        return $this->status === 'approved' && $this->deleted_at === null;
    }
}
