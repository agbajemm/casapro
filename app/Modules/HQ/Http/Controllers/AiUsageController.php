<?php

namespace App\Modules\HQ\Http\Controllers;

use App\Modules\Core\Http\Controllers\ApiController;
use App\Modules\Core\Models\Estate;
use App\Modules\HQ\Policies\HqAiUsagePolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HQ AI usage metering read (core.md 2.1, 3.3, PLAYBOOK 7B). The ai_usage_daily
 * table is owned and written by B6; HQ only reads it via withoutEstateScope().
 * Until B6 lands the table, this degrades to a zeroed shape (see docs/DEPS.md).
 * Policy: HqAiUsagePolicy.
 */
class AiUsageController extends ApiController
{
    public function __construct(private HqAiUsagePolicy $policy) {}

    public function global(Request $request): JsonResponse
    {
        abort_unless($this->policy->view($request->user()), 403);

        return $this->data($this->rollup(null, $request));
    }

    public function forEstate(Request $request, Estate $estate): JsonResponse
    {
        abort_unless($this->policy->view($request->user()), 403);

        return $this->data($this->rollup($estate->id, $request), [
            'budget' => ['daily_token_cap' => $estate->plan?->ai_daily_token_budget ?? 0, 'used_pct' => 0.0],
        ]);
    }

    private function rollup(?int $estateId, Request $request): array
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        // The ai_usage_daily table is owned and written by B6. If it (or the
        // metering columns) is not present, render the designed disabled shape
        // (CONVENTIONS.md AI-degraded 200 rule) rather than erroring.
        if (! Schema::hasTable('ai_usage_daily') || ! Schema::hasColumn('ai_usage_daily', 'usage_date')) {
            return [
                'range' => ['from' => $from, 'to' => $to],
                'status' => 'ai_disabled',
                'totals' => ['input_tokens' => 0, 'output_tokens' => 0, 'cost_estimate' => 0],
                'cache' => ['read_tokens' => 0, 'write_tokens' => 0, 'hit_rate' => 0.0],
                'batch_share' => 0.0,
                'by_surface' => [],
            ];
        }

        $query = DB::table('ai_usage_daily')->whereBetween('usage_date', [$from, $to]);
        if ($estateId !== null) {
            $query->where('estate_id', $estateId);
        }

        $totals = (clone $query)->selectRaw(
            'COALESCE(SUM(input_tokens),0) it, COALESCE(SUM(output_tokens),0) ot, '.
            'COALESCE(SUM(cache_read_tokens),0) crt, COALESCE(SUM(cache_write_tokens),0) cwt, '.
            'COALESCE(SUM(batch_tokens),0) bt'
        )->first();

        $readWrite = ($totals->crt + $totals->cwt);
        $tokenTotal = ($totals->it + $totals->ot);

        $bySurface = (clone $query)
            ->selectRaw('surface, COALESCE(SUM(input_tokens),0) it, COALESCE(SUM(output_tokens),0) ot')
            ->groupBy('surface')->get()
            ->map(fn ($r) => ['surface' => $r->surface, 'input_tokens' => (int) $r->it, 'output_tokens' => (int) $r->ot])
            ->values();

        return [
            'range' => ['from' => $from, 'to' => $to],
            'totals' => [
                'input_tokens' => (int) $totals->it,
                'output_tokens' => (int) $totals->ot,
                // Cost is estimated from token totals (B6 owns pricing config); a
                // nominal kobo-per-1k-tokens estimate keeps the shape populated.
                'cost_estimate' => (int) round($tokenTotal * (config('ai.kobo_per_1k_tokens', 0) / 1000)),
            ],
            'cache' => [
                'read_tokens' => (int) $totals->crt,
                'write_tokens' => (int) $totals->cwt,
                'hit_rate' => $readWrite > 0 ? round($totals->crt / $readWrite, 2) : 0.0,
            ],
            'batch_share' => $tokenTotal > 0 ? round($totals->bt / $tokenTotal, 2) : 0.0,
            'by_surface' => $bySurface,
        ];
    }
}
