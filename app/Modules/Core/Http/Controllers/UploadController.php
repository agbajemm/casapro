<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Services\UploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /uploads: step 1 of the two-step upload (core.md 2.8, 3.11).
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
