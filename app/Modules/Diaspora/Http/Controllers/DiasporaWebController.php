<?php

namespace App\Modules\Diaspora\Http\Controllers;

use App\Modules\Core\Models\Estate;
use App\Modules\Diaspora\Models\OwnerReport;
use App\Modules\Diaspora\Policies\OwnerDashboardPolicy;
use App\Modules\Diaspora\Policies\OwnerReportPolicy;
use App\Modules\Diaspora\Services\OwnerDashboardService;
use App\Modules\Diaspora\Services\OwnerReportPresenter;
use App\Modules\Identity\Models\Unit;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Web (Inertia) mounts for the M12 diaspora owner screens. Every read is
 * object-level scoped to units the caller holds an active owner occupancy on (IDOR
 * primary risk); managers may also view. Mirrors the /api/v1/owner endpoints.
 */
class DiasporaWebController
{
    public function ownerDashboard(Request $request, int $unit, OwnerDashboardService $service, TenantContext $tenant): Response
    {
        $model = Unit::withoutEstateScope()->findOrFail($unit);
        $tenant->set(Estate::findOrFail($model->estate_id));

        if (! app(OwnerDashboardPolicy::class)->view($request->user(), $model)) {
            abort(403);
        }

        return Inertia::render('Diaspora/OwnerDashboard', [
            'dashboard' => $service->dashboard($model),
        ]);
    }

    public function ownerReport(Request $request, int $report, OwnerReportPresenter $presenter, TenantContext $tenant): Response
    {
        $model = OwnerReport::withoutEstateScope()->findOrFail($report);
        $tenant->set(Estate::findOrFail($model->estate_id));

        if (! app(OwnerReportPolicy::class)->view($request->user(), $model)) {
            abort(403);
        }

        $currency = strtolower((string) $request->query('currency', 'ngn'));

        return Inertia::render('Diaspora/OwnerReport', [
            'report' => $presenter->detail($model, $currency),
        ]);
    }
}
