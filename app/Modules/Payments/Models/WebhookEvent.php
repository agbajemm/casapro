<?php

namespace App\Modules\Payments\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * [G] Global webhook dedupe store (B2.md: off the BelongsToEstate trait). The
 * unique (provider, event_signature) index is the dedupe guard (SECURITY.md 9).
 */
class WebhookEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'provider', 'event_signature', 'event_type', 'reference', 'payload',
        'status', 'processed_at', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }
}
