<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Models\GateLog;
use App\Modules\Access\Models\Visitor;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves gate/visitor photos through short-TTL signed URLs from the private disk
 * (SECURITY.md 10.7, checklist 19). The signature is the authorization; no private
 * object has a stable public URL.
 */
class MediaController extends ApiController
{
    public function visitorPhoto(Request $request, int $visitor): Response|JsonResponse
    {
        $model = Visitor::withoutEstateScope()->find($visitor);

        return $this->serve($model?->photo_path);
    }

    public function gateLogPhoto(Request $request, int $log): Response|JsonResponse
    {
        $model = GateLog::withoutEstateScope()->find($log);

        return $this->serve($model?->photo_path);
    }

    private function serve(?string $path): Response|JsonResponse
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return $this->error('not_found', 'Media not found.', [], 404);
        }

        return response(Storage::disk('local')->get($path), 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
