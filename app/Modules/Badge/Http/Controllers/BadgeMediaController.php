<?php

namespace App\Modules\Badge\Http\Controllers;

use App\Modules\Badge\Models\Badge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the authenticated badge photo through a short-TTL signed URL from the
 * private disk (SECURITY.md 10.7). The public verify photo is served separately by
 * the token-gated /v/{token}/photo route.
 */
class BadgeMediaController
{
    public function show(Request $request, int $badge): Response
    {
        $model = Badge::withoutEstateScope()->find($badge);
        $path = $model?->photo_path;

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return response('', 404);
        }

        return response(Storage::disk('local')->get($path), 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
