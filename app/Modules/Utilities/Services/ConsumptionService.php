<?php

namespace App\Modules\Utilities\Services;

use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterReading;

/**
 * Builds the consumption dashboard series (utilities.md 3). Cost is derived from
 * the meter tariff (kobo per unit). The AI forecast field is added only by the
 * degradable seam when AI is enabled; this service never fabricates it.
 */
class ConsumptionService
{
    /**
     * @return array{unit_id:?int, type:string, granularity:string, series:array<int,array{at:string,consumption:float,cost:int}>, current_balance:int}
     */
    public function series(Meter $meter, ?string $from, ?string $to, string $granularity = 'day'): array
    {
        $query = MeterReading::where('meter_id', $meter->id)->orderBy('read_at');

        if ($from) {
            $query->where('read_at', '>=', $from);
        }
        if ($to) {
            $query->where('read_at', '<=', $to);
        }

        $buckets = [];
        foreach ($query->get() as $reading) {
            $at = $this->bucket($reading, $granularity);
            $buckets[$at] ??= 0.0;
            $buckets[$at] += (float) $reading->consumption;
        }

        $series = [];
        foreach ($buckets as $at => $consumption) {
            $series[] = [
                'at' => $at,
                'consumption' => round($consumption, 3),
                'cost' => (int) round($consumption * (int) $meter->tariff_kobo),
            ];
        }

        return [
            'unit_id' => $meter->unit_id,
            'type' => $meter->type,
            'granularity' => $granularity,
            'series' => $series,
            'current_balance' => (int) $meter->balance,
        ];
    }

    private function bucket(MeterReading $reading, string $granularity): string
    {
        return match ($granularity) {
            'month' => $reading->read_at->format('Y-m'),
            'week' => $reading->read_at->format('o-\WW'),
            default => $reading->read_at->format('Y-m-d'),
        };
    }
}
