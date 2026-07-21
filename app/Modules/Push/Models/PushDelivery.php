<?php

namespace App\Modules\Push\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One push_deliveries row per delivery attempt or lifecycle event (push.md Section
 * 5). Statuses: sent, delivered, held (quiet hours), coalesced, summary (morning
 * roll-up), pruned (provider-invalid token removed), failed, skipped. Title/body
 * are the redaction-safe template output only; no sensitive content is stored
 * (checklist item 19). Not estate-scoped by the global scope: HQ reads across
 * estates, and the estate_id column is a plain nullable filter dimension.
 */
class PushDelivery extends Model
{
    public const STATUS_SENT = 'sent';

    public const STATUS_DELIVERED = 'delivered';

    public const STATUS_HELD = 'held';

    public const STATUS_COALESCED = 'coalesced';

    public const STATUS_SUMMARY = 'summary';

    public const STATUS_PRUNED = 'pruned';

    public const STATUS_FAILED = 'failed';

    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'estate_id', 'user_id', 'user_device_id', 'notification_id', 'category',
        'collapse_key', 'status', 'title', 'body', 'route', 'ttl', 'provider_error',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
