<?php

namespace App\Modules\Tours\Http\Controllers;

use App\Modules\Core\Models\Estate;
use App\Modules\Tours\Services\TourService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Web (Inertia) mount for the M13 public tour page. NO-TENANT and PUBLIC: the
 * estate resolves from the page slug and only a published, opted-in page renders.
 * The payload is the strict public subset (TourService::publicPage); the AI
 * concierge stays B6-owned and loads separately.
 */
class TourWebController
{
    public function page(string $slug, TourService $service): Response
    {
        $estate = Estate::where('slug', $slug)->first();
        $tour = $estate ? $service->publicPage($estate) : null;

        abort_if($tour === null, 404);

        return Inertia::render('Tours/PublicTour', ['tour' => $tour]);
    }
}
