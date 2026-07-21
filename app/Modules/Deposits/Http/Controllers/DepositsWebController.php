<?php

namespace App\Modules\Deposits\Http\Controllers;

use App\Modules\Core\Models\Estate;
use App\Modules\Deposits\Models\Deposit;
use App\Modules\Deposits\Policies\DepositPolicy;
use App\Modules\Deposits\Services\DepositService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Web (Inertia) mount for the M11 deposit statement. Both sides see identical
 * figures and evidence; the DepositPolicy scopes access, not field visibility.
 * Mirrors GET /deposits/{deposit}/statement.
 */
class DepositsWebController
{
    public function statement(Request $request, int $deposit, DepositService $service, TenantContext $tenant): Response
    {
        $model = Deposit::withoutEstateScope()->findOrFail($deposit);
        $tenant->set(Estate::findOrFail($model->estate_id));

        if (! app(DepositPolicy::class)->view($request->user(), $model)) {
            abort(403);
        }

        return Inertia::render('Deposits/Statement', [
            'statement' => $service->statement($model),
        ]);
    }
}
