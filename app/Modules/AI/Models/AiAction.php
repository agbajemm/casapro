<?php

namespace App\Modules\AI\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] Server-side tool-call audit (ai.md 4). Never exposed to clients: HQ
 * metering and estate audit tooling only. Inputs are redacted.
 */
class AiAction extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'conversation_id', 'message_id', 'actor_user_id',
        'tool_name', 'input', 'result_summary', 'status', 'latency_ms', 'tokens',
    ];

    protected function casts(): array
    {
        return [
            'input' => 'array',
            'latency_ms' => 'integer',
            'tokens' => 'integer',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
