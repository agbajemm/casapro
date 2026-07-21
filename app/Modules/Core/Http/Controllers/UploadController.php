<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /uploads: step 1 of the two-step upload (core.md 2.8, 3.11).
 *
 * A restricted stayer OTP token (abilities stay:{booking}, me:badge, me:wifi) is
 * permitted here only for the shortlet identity-capture scopes (stayer_id,
 * selfie) so B5's /stay/* flow can attach ID and selfie. Every full-token scope
 * (message, avatar, ...) rejects a stayer token at the ability layer (403).
 */
class UploadController extends ApiController
{
    public function __construct(private UploadService $uploads) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'scope' => ['required', 'string', 'max:40'],
            'filename' => ['required', 'string', 'max:255'],
            'mime' => ['required', 'string', 'max:120'],
            'size' => ['required', 'integer', 'min:1'],
        ]);

        // Token-ability boundary: a restricted (non-'*') token may upload only for
        // the stayer identity-capture scopes.
        if (! $request->user()->tokenCan('*')
            && ! in_array($validated['scope'], UploadService::STAYER_SCOPES, true)) {
            return $this->error('forbidden', 'This token may not upload for this scope.', [], 403);
        }

        $result = $this->uploads->issue(
            $request->user(),
            $validated['scope'],
            $validated['filename'],
            $validated['mime'],
            $validated['size'],
        );

        return $this->data($result, status: 201);
    }
}
