<?php

namespace App\Modules\Utilities\Database\Seeders;

use App\Modules\Core\Models\Estate;
use App\Modules\Identity\Models\Unit;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterReading;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Demo utilities dataset for harbor-point (B2.md Seeds): meters with a reading
 * history and one low-balance meter that trips the meter.low_balance nudge.
 *
 * Wiring into DatabaseSeeder is requested in docs/qa/REQUESTS.md.
 */
class UtilitiesSeeder extends Seeder
{
    public function run(): void
    {
        $estate = Estate::where('slug', 'harbor-point')->first();

        if (! $estate) {
            return;
        }

        app(TenantContext::class)->set($estate);

        $unit12A = Unit::where('label', '12A')->first();
        $unit07B = Unit::where('label', '7B')->first();

        if (! $unit12A || ! $unit07B) {
            return;
        }

        // Power meter on 12A with a healthy prepaid balance and reading history.
        $power = Meter::firstOrCreate(
            ['estate_id' => $estate->id, 'meter_number' => 'PWR-12A-001'],
            [
                'unit_id' => $unit12A->id,
                'type' => 'power',
                'serial' => 'STS-12A-001',
                'label' => 'Unit 12A power',
                'status' => 'active',
                'tariff_kobo' => 23800, // NGN 238 per kWh
                'balance' => 8000000,
                'low_balance_kobo' => 1000000,
            ],
        );
        $this->history($estate->id, $power, [4200.0, 4251.7, 4302.1, 4361.4]);

        // Water meter on 7B.
        $water = Meter::firstOrCreate(
            ['estate_id' => $estate->id, 'meter_number' => 'WTR-7B-001'],
            [
                'unit_id' => $unit07B->id,
                'type' => 'water',
                'label' => 'Unit 7B water',
                'status' => 'active',
                'tariff_kobo' => 5000,
                'balance' => 3000000,
                'low_balance_kobo' => 500000,
            ],
        );
        $this->history($estate->id, $water, [880.0, 902.5, 921.0]);

        // Low-balance power meter on 7B: balance below its threshold.
        $lowMeter = Meter::firstOrCreate(
            ['estate_id' => $estate->id, 'meter_number' => 'PWR-7B-001'],
            [
                'unit_id' => $unit07B->id,
                'type' => 'power',
                'label' => 'Unit 7B power',
                'status' => 'active',
                'tariff_kobo' => 23800,
                'balance' => 400000, // below the 1,000,000 kobo threshold
                'low_balance_kobo' => 1000000,
            ],
        );
        $this->history($estate->id, $lowMeter, [1200.0, 1288.4, 1372.9]);
    }

    /** @param array<int,float> $values */
    private function history(int $estateId, Meter $meter, array $values): void
    {
        if ($meter->readings()->exists()) {
            return;
        }

        $previous = null;
        $day = count($values);

        foreach ($values as $value) {
            MeterReading::create([
                'estate_id' => $estateId,
                'meter_id' => $meter->id,
                'value' => $value,
                'consumption' => $previous !== null ? round($value - $previous, 3) : 0,
                'source' => 'import',
                'read_at' => now()->subDays($day),
            ]);
            $previous = $value;
            $day--;
        }
    }
}
