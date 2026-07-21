<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Models\AiUsageDaily;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Writes token usage to ai_usage_daily (PLAYBOOK 7B.1) including cache read/write
 * and batch-share columns, so the HQ metering read shows cache hit rate and batch
 * share per estate. Every ClaudeClient call is metered here.
 */
class AiMeter
{
    /**
     * @param  array<string,mixed>  $usage  the Anthropic `usage` object
     */
    public function record(int $estateId, string $surface, string $model, array $usage, bool $batched = false): void
    {
        $input = (int) ($usage['input_tokens'] ?? 0);
        $output = (int) ($usage['output_tokens'] ?? 0);
        $cacheRead = (int) ($usage['cache_read_input_tokens'] ?? 0);
        $cacheWrite = (int) ($usage['cache_creation_input_tokens'] ?? 0);

        $row = AiUsageDaily::withoutEstateScope()->firstOrNew([
            'estate_id' => $estateId,
            'usage_date' => Carbon::today()->toDateString(),
            'surface' => $surface,
            'model' => $model,
        ]);

        $row->input_tokens += $input;
        $row->output_tokens += $output;
        $row->cache_read_tokens += $cacheRead;
        $row->cache_write_tokens += $cacheWrite;
        $row->batch_tokens += $batched ? ($input + $output) : 0;
        $row->request_count += 1;
        $row->save();
    }

    /** Tokens spent by an estate today across all surfaces (drives AiGate budgets). */
    public function usedTokensToday(int $estateId): int
    {
        return (int) AiUsageDaily::withoutEstateScope()
            ->where('estate_id', $estateId)
            ->whereDate('usage_date', Carbon::today())
            ->sum(DB::raw('input_tokens + output_tokens'));
    }
}
