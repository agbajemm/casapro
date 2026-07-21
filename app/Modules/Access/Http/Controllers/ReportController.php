<?php

namespace App\Modules\Access\Http\Controllers;

use App\Modules\Access\Models\GateLog;
use App\Modules\Access\Policies\ReportPolicy;
use App\Modules\Access\Support\HandlesModuleAuth;
use App\Modules\Core\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Aggregated entry/exit report (access.md 2.3). Management only. */
class ReportController extends ApiController
{
    use HandlesModuleAuth;

    public function entryExit(Request $request): JsonResponse
    {
        if (! $this->policyAllows($request, ReportPolicy::class, 'view')) {
            return $this->error('forbidden', 'Not permitted.', [], 403);
        }

        $base = GateLog::query()
            ->when($request->filled('from'), fn ($q) => $q->where('created_at', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('created_at', '<=', $request->date('to')));

        return $this->data([
            'entries' => (clone $base)->where('direction', 'in')->count(),
            'exits' => (clone $base)->whereNotNull('exited_at')->count(),
            'walk_ins' => (clone $base)->where('type', 'walk_in')->count(),
            'denied' => (clone $base)->where('verdict', 'deny')->count(),
            'open' => (clone $base)->where('direction', 'in')->whereNull('exited_at')->count(),
        ]);
    }
}
