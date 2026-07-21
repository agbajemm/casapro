<?php

namespace App\Modules\AI\Http\Resources;

use App\Modules\AI\Models\AiConversation;
use App\Modules\AI\Models\AiMessage;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * ai.md conversation detail. Clients see message text and, per message, only the
 * visible tool NAME and coarse STATUS (never raw inputs, results, or another
 * user's data, SECURITY.md b6 item 11).
 *
 * @mixin AiConversation
 */
class ConversationResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'surface' => $this->surface,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
            'messages' => $this->whenLoaded('messages', fn () => $this->messages->map(fn (AiMessage $m) => [
                'id' => 'am_'.$m->id,
                'role' => $m->role,
                'text' => $m->text,
                'tools' => $m->tools ?? [],
                'created_at' => $m->created_at?->toIso8601String(),
            ])->values()),
        ];
    }
}
