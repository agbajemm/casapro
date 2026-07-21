<?php

namespace App\Modules\Messaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => ['required', 'array'],
            'data.reason' => ['required', 'string', 'max:200'],
        ];
    }

    public function reason(): string
    {
        return (string) $this->input('data.reason');
    }
}
