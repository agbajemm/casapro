<?php

namespace App\Modules\HQ\Http\Controllers\Web;

use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Browser-facing HQ console pages (session auth, EnsureHqAdmin on the route
 * group). The API equivalents live in MetricsController, AiUsageController and
 * EstateController; this controller only assembles Inertia page props.
 */
class HqWebController
{
    public function metrics(): Response
    {
        return Inertia::render('HQ/Metrics', [
            'metrics' => [
                'estates' => [
                    'total' => Estate::count(),
                    'active' => Estate::where('status', 'active')->count(),
                    'onboarding' => Estate::where('status', 'onboarding')->count(),
                ],
                'units' => Unit::withoutEstateScope()->count(),
                'occupancies' => [
                    'active' => UnitOccupancy::withoutEstateScope()->where('status', 'active')->count(),
                    'closed' => UnitOccupancy::withoutEstateScope()->where('status', 'closed')->count(),
                ],
            ],
        ]);
    }

    public function estates(): Response
    {
        return Inertia::render('HQ/Estates/Index', [
            'estates' => Estate::orderBy('name')->get(['id', 'name', 'slug', 'type', 'status', 'plan_id']),
        ]);
    }

    public function onboarding(): Response
    {
        return Inertia::render('HQ/Estates/Onboarding');
    }
}
