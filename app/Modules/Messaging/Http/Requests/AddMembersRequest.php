<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.user_ids' => ['required', 'array', 'min:1', 'max:200'],
            'data.user_ids.*' => ['integer'],
        ];
    }

    /** @return array<int,int> */
    public function userIds(): array
    {
        return collect($this->input('data.user_ids', []))->map(fn ($id) => (int) $id)->all();
    }
}
