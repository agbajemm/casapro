<?php

namespace App\Modules\Amenities\Support;

use Carbon\CarbonInterface;

/**
 * Quiet-hours arithmetic (amenities.md). Windows are stored as HH:MM strings and may
 * wrap past midnight (e.g. 22:00 to 06:00). A slot whose start falls inside the
 * window is quiet and not bookable.
 */
class QuietHours
{
    /** Whether the given moment's time-of-day falls inside [from, to) with wraparound. */
    public static function covers(?string $from, ?string $to, CarbonInterface $moment): bool
    {
        if (! $from || ! $to) {
            return false;
        }

        $minutes = $moment->hour * 60 + $moment->minute;
        $start = self::toMinutes($from);
        $end = self::toMinutes($to);

        if ($start === $end) {
            return false; // zero-width window
        }

        if ($start < $end) {
            return $minutes >= $start && $minutes < $end;
        }

        // Wraparound window (e.g. 22:00 to 06:00).
        return $minutes >= $start || $minutes < $end;
    }

    /** Whether the given moment falls inside the operating window [openFrom, openTo). */
    public static function withinOperating(?string $openFrom, ?string $openTo, CarbonInterface $moment): bool
    {
        if (! $openFrom || ! $openTo) {
            return true; // no operating window configured: always open
        }

        return self::covers($openFrom, $openTo, $moment);
    }

    private static function toMinutes(string $hhmm): int
    {
        [$h, $m] = array_pad(explode(':', $hhmm), 2, '0');

        return ((int) $h) * 60 + (int) $m;
    }
}
