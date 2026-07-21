<?php

namespace App\Modules\AI\Models;

use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * [T] One stored conversation turn. Secrets and full PII are redacted before
 * write; `tools` holds only client-visible name + status.
 */
class AiMessage extends Model
{
    use BelongsToEstate;

    protected $fillable = [
        'estate_id', 'conversation_id', 'role', 'text',
        'tools', 'meta', 'input_tokens', 'output_tokens',
    ];

    protected function casts(): array
    {
        return [
            'tools' => 'array',
            'meta' => 'array',
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(AiConversation::class, 'conversation_id');
    }
}
