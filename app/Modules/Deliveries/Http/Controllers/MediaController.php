<?php

namespace App\Modules\Deliveries\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Deliveries\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Short-TTL signed proof-photo delivery (SECURITY.md 10.7). The signature is the
 * authorization (behind auth:sanctum); the image lives on the private disk under
 * estates/{estate_id}/... and is served only through the signed URL the presenter
 * mints. Purged with the delivery's PII on the 180-day schedule.
 */
class MediaController extends ApiController
{
    public function proof(Request $request, int $delivery)
    {
        $model = Delivery::withoutEstateScope()->find($delivery);
        if (! $model || ! $model->proof_photo_path) {
            return $this->error('not_found', 'Proof photo not found.', [], 404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($model->proof_photo_path)) {
            return $this->error('not_found', 'Proof photo not found.', [], 404);
        }

        return new Response($disk->get($model->proof_photo_path), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
