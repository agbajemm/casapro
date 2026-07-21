<?php

namespace App\Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWatchlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'subject_type' => ['required', 'in:person,plate,phone'],
            'name' => ['nullable', 'string', 'max:120'],
            'plate' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:20'],
            'reason' => ['required', 'string', 'max:255'],
            'due_process_note' => ['nullable', 'string', 'max:2000'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['string', 'max:60'],
        ];
    }
}
