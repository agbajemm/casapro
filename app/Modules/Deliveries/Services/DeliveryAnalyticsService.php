<?php

namespace App\Modules\Deliveries\Services;

use App\Modules\Deliveries\Models\Delivery;
use Illuminate\Support\Carbon;

/**
 * Manager volume analytics (deliveries.md 3.6): peak hours, per-vendor mix, and
 * custody-aging buckets. Estate-scoped (BelongsToEstate applies through the bound
 * TenantContext). Pure reads, no PII beyond vendor labels.
 */
class DeliveryAnalyticsService
{
    /**
     * @return array<string,mixed>
     */
    public function analytics(int $estateId, ?string $from, ?string $to): array
    {
        $start = $from ? Carbon::parse($from) : now()->subDays(7);
        $end = $to ? Carbon::parse($to) : now();

        $base = Delivery::query()
            ->where('estate_id', $estateId)
            ->whereBetween('created_at', [$start, $end]);

        $total = (clone $base)->count();

        $peakHours = (clone $base)
            ->get(['created_at'])
            ->groupBy(fn (Delivery $d) => (int) $d->created_at->timezone('Africa/Lagos')->format('G'))
            ->map->count()
            ->sortDesc()
            ->take(6)
            ->map(fn ($count, $hour) => ['hour' => (int) $hour, 'count' => $count])
            ->values();

        $byVendor = (clone $base)
            ->whereNotNull('vendor')
            ->get(['vendor'])
            ->groupBy('vendor')
            ->map->count()
            ->sortDesc()
            ->take(10)
            ->map(fn ($count, $vendor) => ['vendor' => $vendor, 'count' => $count])
            ->values();

        return [
            'window' => $start->toDateString().'..'.$end->toDateString(),
            'total' => $total,
            'peak_hours' => $peakHours,
            'by_vendor' => $byVendor,
            'custody_aging' => $this->agingBuckets($estateId),
        ];
    }

    /**
     * Custody-aging buckets: uncollected parcels grouped by how long they have sat in
     * custody. Feeds the manager board and the aging sweep threshold.
     *
     * @return array{under_24h:int, one_to_three_days:int, over_three_days:int}
     */
    public function agingBuckets(int $estateId): array
    {
        $open = Delivery::query()
            ->where('estate_id', $estateId)
            ->where('status', 'in_custody')
            ->whereNotNull('custody_at')
            ->get(['custody_at']);

        $now = now();
        $buckets = ['under_24h' => 0, 'one_to_three_days' => 0, 'over_three_days' => 0];

        foreach ($open as $d) {
            $hours = $d->custody_at->diffInHours($now);
            if ($hours < 24) {
                $buckets['under_24h']++;
            } elseif ($hours < 72) {
                $buckets['one_to_three_days']++;
            } else {
                $buckets['over_three_days']++;
            }
        }

        return $buckets;
    }
}
