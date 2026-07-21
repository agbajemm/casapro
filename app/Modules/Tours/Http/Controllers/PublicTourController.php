<?php

namespace App\Modules\Tours\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Estate;
use App\Modules\Tours\Http\Requests\CreateTourRequestRequest;
use App\Modules\Tours\Services\TourService;
use Illuminate\Http\JsonResponse;

/**
 * Public tour surface (tours.md M13). NO-TENANT: the estate resolves from the
 * page slug and only opted-in pages resolve. Payloads are a strict allowlisted
 * subset; the tour request honeypot silent-drops bots; a request returns only an
 * opaque reference, never an enumerable id or echoed PII. The AI tour concierge
 * is served by B6 (docs/qa/REQUESTS.md); this controller owns the page + leads.
 */
class PublicTourController extends ApiController
{
    use \App\Modules\Shortlet\Support\HandlesModuleAuth;

    public function page(string $estateSlug, TourService $service): JsonResponse
    {
        $estate = Estate::where('slug', $estateSlug)->first();
        $payload = $estate ? $service->publicPage($estate) : null;

        if (! $payload) {
            return $this->error('not_found', 'Tour page not found.', [], 404);
        }

        return $this->data($payload);
    }

    public function units(string $estateSlug, TourService $service): JsonResponse
    {
        $estate = Estate::where('slug', $estateSlug)->first();
        if (! $estate || ! $service->publicPage($estate)) {
            return $this->error('not_found', 'Tour page not found.', [], 404);
        }

        return $this->data($service->publicUnits($estate));
    }

    public function storeRequest(CreateTourRequestRequest $request, string $estateSlug, TourService $service): JsonResponse
    {
        $estate = Estate::where('slug', $estateSlug)->first();
        if (! $estate || ! $service->publicPage($estate)) {
            return $this->error('not_found', 'Tour page not found.', [], 404);
        }

        $result = $service->createRequest($estate, $request->validated());

        // Honeypot hit: a 200 success shell with no record created (silent drop).
        if ($result['dropped']) {
            return $this->data(['status' => 'received', 'message' => 'Thanks, a manager will confirm a slot shortly.']);
        }

        return $this->data([
            'reference' => $result['reference'],
            'status' => 'new',
            'message' => 'Thanks, a manager will confirm a slot shortly.',
        ], status: 201);
    }
}
