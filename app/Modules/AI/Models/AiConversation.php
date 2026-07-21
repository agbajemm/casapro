<?php

namespace App\Modules\AI\Models;

use App\Models\User;
use App\Support\Tenancy\BelongsToEstate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * [T] An AI chat session on one surface (ai.md). Tenant-scoped.
 */
class AiConversation extends Model
{
    use BelongsToEstate;

    public const SURFACES = ['concierge', 'manager_copilot', 'tour'];

    protected $fillable = [
        'estate_id', 'user_id', 'surface', 'status',
        'summary', 'session_token_hash', 'meta',
    ];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'conversation_id')->orderBy('id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(AiAction::class, 'conversation_id');
    }
}
