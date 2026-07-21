<?php

namespace App\Modules\Messaging\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] M14 attachment. path is private-disk only; reads flow through a short-TTL,
 * membership-checked signed URL (A5), never the raw path.
 */
class MessageAttachment extends Model
{
    use BelongsToEstate;

    protected $fillable = ['estate_id', 'message_id', 'path', 'mime', 'bytes', 'meta'];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'bytes' => 'integer',
        ];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }
}
