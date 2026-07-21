<?php

namespace App\Modules\Wifi\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWifiNetworkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ssid' => ['sometimes', 'string', 'max:64'],
            'security_type' => ['sometimes', 'in:WPA,WPA2,WPA3,nopass'],
            'band' => ['nullable', 'string', 'max:60'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'isp_contact' => ['nullable', 'array'],
            'sharing_rule' => ['nullable', 'in:none,guest'],
        ];
    }
}
