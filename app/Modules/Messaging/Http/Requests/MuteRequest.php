<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** POST /channels/{id}/mute. duration: 8h | 1w | forever | off (messaging.md 3). */
class MuteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.duration' => ['required', 'in:8h,1w,forever,off'],
        ];
    }

    public function duration(): string
    {
        return (string) $this->input('data.duration');
    }
}
