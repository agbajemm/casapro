<?php

namespace App\Modules\HQ\Http\Controllers\Web;

use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Modules\Identity\Models\UnitOccupancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
            'aiUsage' => $this->aiUsage(),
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

    /** Month-to-date rollup of ai_usage_daily (written by B6; zeroed shape when absent). */
    private function aiUsage(): array
    {
        if (! Schema::hasTable('ai_usage_daily')) {
            return [
                'totals' => ['input_tokens' => 0, 'output_tokens' => 0, 'cost_estimate' => 0],
                'cache' => ['hit_rate' => 0.0],
                'batch_share' => 0.0,
            ];
        }

        $t = DB::table('ai_usage_daily')
            ->whereBetween('usage_date', [now()->startOfMonth()->toDateString(), now()->toDateString()])
            ->selectRaw(
                'COALESCE(SUM(input_tokens),0) it, COALESCE(SUM(output_tokens),0) ot, '.
                'COALESCE(SUM(cache_read_tokens),0) crt, COALESCE(SUM(cache_write_tokens),0) cwt, '.
                'COALESCE(SUM(batch_tokens),0) bt'
            )
            ->first();

        $tokens = (int) $t->it + (int) $t->ot;

        return [
            'totals' => [
                'input_tokens' => (int) $t->it,
                'output_tokens' => (int) $t->ot,
                'cost_estimate' => (int) round($tokens * (config('ai.kobo_per_1k_tokens', 0) / 1000)),
            ],
            'cache' => [
                'hit_rate' => ($t->it + $t->crt) > 0 ? round($t->crt / ($t->it + $t->crt), 3) : 0.0,
            ],
            'batch_share' => $tokens > 0 ? round((int) $t->bt / $tokens, 3) : 0.0,
        ];
    }
}
