<?php

declare(strict_types=1);

/**
 * Determines whether a given Jalali year is a leap year (kabiseh).
 *
 * The Solar Hijri calendar uses a 33-year cycle with 8 leap years. The leap
 * pattern follows the formula:
 *
 *     (((year + 12) mod 33) mod 4) === 1
 *
 * which is the same algorithm used by the original library and matches the
 * behaviour of the astronomical computations produced by the Khayyam /
 * Birashk approximation. The class is intentionally final and purely
 * static: callers never instantiate it.
 */

namespace Jalali\Calendar;

final class LeapYearChecker
{
    /** Cycle length of the Solar Hijri leap pattern. */
    public const int CYCLE_LENGTH = 33;

    /** Number of leap years inside each 33-year cycle. */
    public const int LEAPS_PER_CYCLE = 8;

    /**
     * This class is intentionally not instantiable.
     */
    private function __construct()
    {
    }

    /**
     * Return true when the supplied Jalali year is a leap year (366 days,
     * Esfand has 30 days instead of 29).
     *
     * @param int $year Jalali year.
     *
     * @return bool
     */
    public static function isLeap(int $year): bool
    {
        return ((($year + 12) % self::CYCLE_LENGTH) % 4) === 1;
    }

    /**
     * Return the count of leap years that occurred strictly before the
     * given year inside its 33-year cycle. Useful for arithmetic on the
     * position of the year inside the cycle.
     *
     * @param int $year Jalali year.
     *
     * @return int
     */
    public static function leapCountBeforeInCycle(int $year): int
    {
        $count = 0;
        $cycleStart = $year - ((($year + 12) % self::CYCLE_LENGTH));
        for ($y = $cycleStart; $y < $year; $y++) {
            if (self::isLeap($y)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Return the total number of days in the given Jalali year.
     *
     * @param int $year Jalali year.
     *
     * @return int Either 365 or 366.
     */
    public static function daysInYear(int $year): int
    {
        return self::isLeap($year) ? 366 : 365;
    }
}
