<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\DataExport;
use App\Modules\Core\Models\DeletionRequest;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * NDPR data-subject rights, self-service (core.md 2.6). Export creation and
 * deletion requests are step-up gated by RequireStepUp middleware on the routes.
 */
class NdprController extends ApiController
{
    public function createExport(Request $request): JsonResponse
    {
        $export = DataExport::create([
            'user_id' => $request->user()->id,
            'status' => 'processing',
            'includes' => ['profile', 'messages', 'devices', 'invoices', 'occupancies'],
        ]);

        // Assembly is async in production (queued). The job marks it ready and
        // attaches a short-TTL signed archive URL.

        return $this->data([
            'job_id' => 'exp_'.$export->id,
            'status' => 'processing',
            'requested_at' => $export->created_at->toIso8601String(),
        ], status: 202);
    }

    public function showExport(Request $request): JsonResponse
    {
        $export = DataExport::where('user_id', $request->user()->id)->orderByDesc('id')->first();

        if (! $export) {
            return $this->data(['status' => 'none']);
        }

        return $this->data([
            'job_id' => 'exp_'.$export->id,
            'status' => $export->status,
            'archive_url' => $export->status === 'ready' ? $export->archive_path : null,
            'expires_at' => $export->expires_at?->toIso8601String(),
            'includes' => $export->includes,
        ]);
    }

    public function deletionRequest(Request $request): JsonResponse
    {
        $row = DeletionRequest::create([
            'user_id' => $request->user()->id,
            'estate_id' => app(TenantContext::class)->id(),
            'status' => 'pending',
        ]);

        return $this->data(['request_id' => $row->id, 'status' => 'pending'], status: 202);
    }
}
