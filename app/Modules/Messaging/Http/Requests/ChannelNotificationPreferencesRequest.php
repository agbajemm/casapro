<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT /me/notification-preferences/channels (messaging.md 3, channel scopes). The
 * base matrix is owned by core.md; M14 only adds per-channel new_messages levels.
 * Quiet-by-default: mentions/replies are immediate, reactions coalesce (product
 * constants), new_messages defaults to the hourly digest.
 */
class ChannelNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.channels' => ['nullable', 'array'],
            'data.channels.*.new_messages' => ['required', 'in:immediate,digest_hourly,digest_daily,off'],
            'data.reactions' => ['nullable', 'in:coalesced'],
            'data.mentions' => ['nullable', 'in:immediate'],
            'data.replies' => ['nullable', 'in:immediate'],
        ];
    }

    /** @return array<int,string> channel_id => new_messages level */
    public function channelLevels(): array
    {
        $out = [];
        foreach ((array) $this->input('data.channels', []) as $id => $cfg) {
            if (isset($cfg['new_messages'])) {
                $out[(int) $id] = $cfg['new_messages'];
            }
        }

        return $out;
    }
}
