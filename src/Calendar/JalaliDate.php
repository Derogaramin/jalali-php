<?php

declare(strict_types=1);

/**
 * Immutable value object representing a date in the Solar Hijri calendar.
 *
 * The object is constructed from a (year, month, day) triple, performs
 * validation against the calendar rules, and exposes a rich set of derived
 * properties commonly required by formatters: day-of-year, leap status,
 * weekday, animal-year symbol and more. Mutating operations such as
 * `addDays()` return a new instance, preserving immutability.
 *
 * Internally the object delegates calendar-specific mathematics (leap
 * detection, days per month) to {@see LeapYearChecker} and the
 * {@see JalaliMonth} enum so the rules live in a single source of truth.
 */

namespace Jalali\Calendar;

use Jalali\Exception\InvalidDateException;

final readonly class JalaliDate
{
    /**
     * @param int $year  Jalali year, must be greater than zero.
     * @param int $month Jalali month, must be in the range 1..12.
     * @param int $day   Jalali day, must be valid for the given year/month.
     */
    public function __construct(
        public int $year,
        public int $month,
        public int $day,
    ) {
        if ($year < 1) {
            throw InvalidDateException::yearNotPositive($year);
        }
        if ($month < 1 || $month > 12) {
            throw InvalidDateException::monthOutOfRange($month);
        }
        $monthEnum = JalaliMonth::from($month);
        $maxDay = $monthEnum->daysInMonth($year);
        if ($day < 1 || $day > $maxDay) {
            throw InvalidDateException::dayOverflow($year, $month, $day, $maxDay);
        }
    }

    /**
     * Build the object from a numeric month, useful when callers do not
     * have an enum instance available.
     *
     * @param int $year  Year.
     * @param int $month Month (1..12).
     * @param int $day   Day.
     *
     * @return self
     */
    public static function fromParts(int $year, int $month, int $day): self
    {
        return new self($year, $month, $day);
    }

    /**
     * Return the JalaliMonth enum case for this date.
     *
     * @return JalaliMonth
     */
    public function monthEnum(): JalaliMonth
    {
        return JalaliMonth::from($this->month);
    }

    /**
     * Return the season this date belongs to.
     *
     * @return JalaliSeason
     */
    public function season(): JalaliSeason
    {
        return JalaliSeason::fromMonth($this->month);
    }

    /**
     * Return the animal-year symbol associated with the year of this date.
     *
     * @return JalaliAnimal
     */
    public function animal(): JalaliAnimal
    {
        return JalaliAnimal::fromYear($this->year);
    }

    /**
     * Whether the year of this date is a leap year (366 days).
     *
     * @return bool
     */
    public function isLeap(): bool
    {
        return LeapYearChecker::isLeap($this->year);
    }

    /**
     * Total number of days in the year of this date (365 or 366).
     *
     * @return int
     */
    public function daysInYear(): int
    {
        return LeapYearChecker::daysInYear($this->year);
    }

    /**
     * Number of days remaining in the year, including the current day.
     *
     * @return int
     */
    public function daysRemainingInYear(): int
    {
        return $this->daysInYear() - $this->dayOfYear();
    }

    /**
     * Zero-based day-of-year index (Farvardin 1 = 0, Esfand 29/30 = 364/365).
     *
     * Matches the original library's `$doy` variable so that calculations
     * depending on it stay byte-for-byte identical.
     *
     * @return int
     */
    public function dayOfYear(): int
    {
        if ($this->month < 7) {
            return ($this->month - 1) * 31 + $this->day - 1;
        }
        return ($this->month - 7) * 30 + $this->day + 185;
    }

    /**
     * One-based day-of-year index (Farvardin 1 = 1).
     *
     * @return int
     */
    public function dayOfYearOneBased(): int
    {
        return $this->dayOfYear() + 1;
    }

    /**
     * Number of completed weeks since the start of the year, following the
     * algorithm used by the original library's `W` token. The year-start
     * weekday is resolved locally from a known reference (1375-01-01 =
     * Jalali Wednesday) so the calculation does not depend on the
     * Gregorian bridge.
     *
     * The return value is a two-digit string (01..53) matching the
     * original behaviour.
     *
     * @return string
     */
    public function weekOfYear(): string
    {
        $doy = $this->dayOfYear();
        $kab = $this->isLeap() ? 1 : 0;
        $yearStartWday = $this->computeYearStartWeekday();
        $avs = $yearStartWday - ($doy % 7);
        if ($avs < 0) {
            $avs += 7;
        }
        $num = (int) (($doy + $avs) / 7);
        if ($avs < 4) {
            $num++;
        } elseif ($num < 1) {
            $cycle = (($this->year % 33) % 4) - 2;
            $leapCheck = (int) (($this->year % 33) * 0.05);
            $fallback = ($cycle === $leapCheck) ? 5 : 4;
            $num = ($avs === 4 || $avs === $fallback) ? 53 : 52;
        }
        $aks = $avs + $kab;
        if ($aks === 7) {
            $aks = 0;
        }
        if (($kab + 363 - $doy) < $aks && $aks < 3) {
            return '01';
        }
        return $num < 10 ? '0' . $num : (string) $num;
    }

    /**
     * Compute the Jalali weekday (0=Saturday..6=Friday) of Farvardin 1st
     * for the year of this date, using the 33-year cycle and a known
     * reference point: 1375-01-01 was a Jalali Wednesday (=4).
     *
     * @return int
     */
    private function computeYearStartWeekday(): int
    {
        $referenceYear = 1375;
        $referenceWday = 4; // Jalali Wednesday
        $diff = $this->year - $referenceYear;
        if ($diff === 0) {
            return $referenceWday;
        }
        $sign = $diff < 0 ? -1 : 1;
        $absDiff = \abs($diff);
        $wday = $referenceWday;
        for ($i = 0; $i < $absDiff; $i++) {
            // Determine the year whose length affects the shift.
            // When moving forward, we add the length of year (referenceYear + i).
            // When moving backward, we subtract the length of (referenceYear - i - 1).
            $y = $sign > 0 ? $referenceYear + $i : $referenceYear - $i - 1;
            $daysInYear = LeapYearChecker::isLeap($y) ? 366 : 365;
            $wday = ($wday + $sign * ($daysInYear % 7) + 7) % 7;
        }
        return $wday;
    }

    /**
     * Whether this date equals another JalaliDate.
     *
     * @param self $other Date to compare against.
     *
     * @return bool
     */
    public function equals(self $other): bool
    {
        return $this->year === $other->year
            && $this->month === $other->month
            && $this->day === $other->day;
    }

    /**
     * Compare this date to another. Returns -1, 0 or 1.
     *
     * @param self $other Date to compare against.
     *
     * @return int
     */
    public function compare(self $other): int
    {
        if ($this->year !== $other->year) {
            return $this->year <=> $other->year;
        }
        if ($this->month !== $other->month) {
            return $this->month <=> $other->month;
        }
        return $this->day <=> $other->day;
    }

    /**
     * Return a new JalaliDate shifted by a number of days. Days may be
     * negative; the conversion is done locally without depending on the
     * Gregorian converter so the value object stays self-contained.
     *
     * @param int $days Number of days to add (may be negative).
     *
     * @return self
     */
    public function addDays(int $days): self
    {
        if ($days === 0) {
            return $this;
        }
        $totalDays = $this->dayOfYear() + $days;
        $year = $this->year;

        while ($totalDays < 0) {
            $year--;
            $totalDays += LeapYearChecker::daysInYear($year);
        }
        while ($totalDays >= LeapYearChecker::daysInYear($year)) {
            $totalDays -= LeapYearChecker::daysInYear($year);
            $year++;
        }
        return self::fromDayOfYear($year, $totalDays);
    }

    /**
     * Build a JalaliDate from a zero-based day-of-year index and a year.
     *
     * @param int $year Year.
     * @param int $doy  Zero-based day-of-year index.
     *
     * @return self
     */
    public static function fromDayOfYear(int $year, int $doy): self
    {
        if ($doy < 186) {
            $month = 1 + (int) ($doy / 31);
            $day = 1 + ($doy % 31);
        } else {
            $remaining = $doy - 186;
            $month = 7 + (int) ($remaining / 30);
            $day = 1 + ($remaining % 30);
        }
        return new self($year, $month, $day);
    }

    /**
     * Format the date as `YYYY/MM/DD`, optionally with a custom separator.
     *
     * @param string $separator Separator placed between year, month and day.
     *
     * @return string
     */
    public function toIsoLikeString(string $separator = '/'): string
    {
        return \sprintf(
            '%04d%s%02d%s%02d',
            $this->year,
            $separator,
            $this->month,
            $separator,
            $this->day,
        );
    }

    /**
     * String representation delegating to {@see toIsoLikeString()} with the
     * default `/` separator.
     *
     * @return string
     */
    public function __toString(): string
    {
        return $this->toIsoLikeString();
    }
}
