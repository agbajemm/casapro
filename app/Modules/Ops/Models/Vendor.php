<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** [T] Vendor registry with document expiry tracking. Role-gated access. */
class Vendor extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'name', 'category', 'contact_name', 'phone', 'email', 'doc_status', 'status', 'meta'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(VendorDocument::class);
    }
}
