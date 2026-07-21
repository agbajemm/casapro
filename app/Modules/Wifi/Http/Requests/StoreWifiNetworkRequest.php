<?php

namespace App\Modules\Wifi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWifiNetworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'scope' => ['required', 'in:estate,building,amenity,unit'],
            'scope_id' => ['nullable', 'integer', 'required_unless:scope,estate'],
            'ssid' => ['required', 'string', 'max:64'],
            'security_type' => ['required', 'in:WPA,WPA2,WPA3,nopass'],
            'band' => ['nullable', 'string', 'max:60'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'isp_contact' => ['nullable', 'array'],
            'isp_contact.name' => ['nullable', 'string', 'max:120'],
            'isp_contact.phone' => ['nullable', 'string', 'max:20'],
            'sharing_rule' => ['nullable', 'in:none,guest'],
        ];
    }
}
