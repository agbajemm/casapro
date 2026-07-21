<?php

namespace App\Modules\Deposits\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDepositRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'booking_id' => ['nullable', 'integer', 'min:1', 'required_without:occupancy_id'],
            'occupancy_id' => ['nullable', 'integer', 'min:1', 'required_without:booking_id'],
            'required_kobo' => ['required', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'in:NGN'],
        ];
    }
}
