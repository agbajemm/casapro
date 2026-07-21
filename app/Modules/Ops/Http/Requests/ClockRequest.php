<?php

namespace App\Modules\Ops\Http\Requests;

/** Clock-in/out (ops.md): QR token plus lat/lng verified against the geofence. */
class ClockRequest extends OpsFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'qr_token' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
