<?php

namespace App\Modules\Push\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The quiet-hours engine (Addendum B B2, push.md Section 4). Default window 22:00
 * to 07:00 Africa/Lagos, per-user editable. A non-urgent push generated inside the
 * window is held for the morning summary; the urgent set bypasses it. The window
 * wraps midnight (start greater than end), which is the default case, and is
 * evaluated in the user's configured timezone.
 */
class QuietHours
{
    /**
     * @param  array{enabled:bool,start:string,end:string,timezone:string}  $window
     */
    public function isWithin(array $window, ?CarbonInterface $now = null): bool
    {
        if (! ($window['enabled'] ?? true)) {
            return false;
        }

        $tz = $window['timezone'] ?? 'Africa/Lagos';
        $moment = CarbonImmutable::instance($now ?? CarbonImmutable::now())->setTimezone($tz);

        $minutes = $moment->hour * 60 + $moment->minute;
        $start = $this->toMinutes($window['start'] ?? '22:00');
        $end = $this->toMinutes($window['end'] ?? '07:00');

        if ($start === $end) {
            return false; // zero-length window is effectively off
        }

        if ($start < $end) {
            // Same-day window, for example 13:00 to 14:00.
            return $minutes >= $start && $minutes < $end;
        }

        // Wrap-around window (the default), for example 22:00 to 07:00.
        return $minutes >= $start || $minutes < $end;
    }

    private function toMinutes(string $hhmm): int
    {
        [$h, $m] = array_pad(explode(':', $hhmm), 2, '0');

        return ((int) $h) * 60 + ((int) $m);
    }
}
