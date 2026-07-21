<?php

namespace App\Modules\Ops\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;

/** [T] Vendor compliance document; expiry drives 30/7/1 day alerts. */
class VendorDocument extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'vendor_id', 'kind', 'upload_token', 'file_ref', 'expires_at', 'status'];

    protected function casts(): array
    {
        return ['expires_at' => 'date'];
    }
}
