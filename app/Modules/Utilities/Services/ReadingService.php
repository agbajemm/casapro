<?php

namespace App\Modules\Utilities\Services;

use App\Modules\Core\Automation\AutomationDispatcher;
use App\Modules\Utilities\Events\MeterLowBalance;
use App\Modules\Utilities\Events\ReadingRecorded;
use App\Modules\Utilities\Models\Meter;
use App\Modules\Utilities\Models\MeterReading;
use Carbon\CarbonInterface;
use RuntimeException;

/**
 * Records meter readings and derives consumption server-side from the previous
 * reading (utilities.md 3.1). Resident-submitted readings are flagged for review
 * before they can drive billing or vending (SEC-P2-15).
 */
class ReadingService
{
    public function __construct(private AutomationDispatcher $dispatcher) {}

    public function record(
        Meter $meter,
        float $value,
        CarbonInterface $readAt,
        string $source = 'manual',
        ?int $recordedBy = null,
        bool $allowRollover = false,
    ): MeterReading {
        $previous = $meter->readings()->orderByDesc('read_at')->first();

        $consumption = 0.0;
        if ($previous) {
            if ($value < (float) $previous->value && ! $allowRollover) {
                throw new RuntimeException('value_below_last_reading');
            }
            $consumption = max(0.0, $value - (float) $previous->value);
        }

        $reading = MeterReading::create([
            'estate_id' => $meter->estate_id,
            'meter_id' => $meter->id,
            'value' => $value,
            'consumption' => $consumption,
            'source' => $source,
            'flagged_for_review' => $source === 'resident',
            'recorded_by' => $recordedBy,
            'read_at' => $readAt,
        ]);

        $this->dispatcher->dispatch(new ReadingRecorded($meter->estate_id, [
            'meter_id' => $meter->id,
            'value' => $value,
            'consumption' => $consumption,
            'source' => $source,
        ]));

        return $reading;
    }

    /**
     * Fire the low-balance nudge when a meter crosses its threshold.
     */
    public function checkLowBalance(Meter $meter): bool
    {
        if (! $meter->isLowBalance()) {
            return false;
        }

        $this->dispatcher->dispatch(new MeterLowBalance($meter->estate_id, [
            'meter_id' => $meter->id,
            'unit_id' => $meter->unit_id,
            'balance' => (int) $meter->balance,
            'threshold' => (int) $meter->low_balance_kobo,
        ]));

        return true;
    }
}
