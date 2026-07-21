<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreChannelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.name' => ['required', 'string', 'max:80'],
            'data.type' => ['nullable', 'in:group'],
            'data.member_ids' => ['nullable', 'array', 'max:200'],
            'data.member_ids.*' => ['integer'],
        ];
    }

    /** @return array<int,int> */
    public function memberIds(): array
    {
        return collect($this->input('data.member_ids', []))->map(fn ($id) => (int) $id)->all();
    }

    public function name(): string
    {
        return (string) $this->input('data.name');
    }
}
