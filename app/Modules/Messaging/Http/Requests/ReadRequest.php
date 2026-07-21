<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.last_read_message_id' => ['required', 'integer', 'min:0'],
        ];
    }

    public function lastReadId(): int
    {
        return (int) $this->input('data.last_read_message_id');
    }
}
