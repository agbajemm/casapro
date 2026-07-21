<?php

namespace App\Modules\Tours\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTourPageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'published' => ['sometimes', 'boolean'],
            'blurb' => ['nullable', 'string', 'max:4000'],
            'gallery' => ['nullable', 'array', 'max:40'],
            'gallery.*.url' => ['required_with:gallery', 'string', 'max:2000'],
            'gallery.*.caption' => ['nullable', 'string', 'max:200'],
            'amenities' => ['nullable', 'array', 'max:40'],
            'amenities.*' => ['string', 'max:60'],
            'virtual_tours' => ['nullable', 'array', 'max:10'],
            'virtual_tours.*.kind' => ['required_with:virtual_tours', 'string', 'max:40'],
            'virtual_tours.*.embed_url' => ['required_with:virtual_tours', 'url', 'max:2000'],
            'contact' => ['nullable', 'array'],
            'contact.phone' => ['nullable', 'string', 'max:20'],
            'contact.email' => ['nullable', 'email', 'max:200'],
            'concierge_enabled' => ['sometimes', 'boolean'],
        ];
    }
}
