<?php

declare(strict_types=1);

/**
 * Thrown when a Jalali date composed from year/month/day fails validation.
 *
 * The exception carries the offending triplet so callers can introspect the
 * exact input that produced the error without having to parse the message.
 */

namespace Jalali\Exception;

final class InvalidDateException extends JalaliException
{
    /**
     * @param int $year  Jalali year that triggered the failure.
     * @param int $month Jalali month (1..12) that triggered the failure.
     * @param int $day   Jalali day (1..31) that triggered the failure.
     * @param string $reason Optional short reason describing the failure.
     */
    public function __construct(
        private readonly int $year,
        private readonly int $month,
        private readonly int $day,
        string $reason = 'invalid Jalali date',
    ) {
        parent::__construct(
            \sprintf('Invalid Jalali date %d/%02d/%02d: %s', $year, $month, $day, $reason),
        );
    }

    public function year(): int
    {
        return $this->year;
    }

    public function month(): int
    {
        return $this->month;
    }

    public function day(): int
    {
        return $this->day;
    }

    /**
     * Convenience factory used when the day exceeds the month length.
     *
     * @param int $year   Year being validated.
     * @param int $month  Month being validated.
     * @param int $day    Day being validated.
     * @param int $maxDay Maximum allowed day for the given year/month.
     *
     * @return self
     */
    public static function dayOverflow(int $year, int $month, int $day, int $maxDay): self
    {
        return new self(
            $year,
            $month,
            $day,
            \sprintf('day %d exceeds maximum %d for month %d', $day, $maxDay, $month),
        );
    }

    /**
     * Convenience factory used when the month is out of the 1..12 range.
     *
     * @param int $month Month value that failed validation.
     *
     * @return self
     */
    public static function monthOutOfRange(int $month): self
    {
        return new self(0, $month, 0, 'month must be between 1 and 12');
    }

    /**
     * Convenience factory used when the year is non-positive.
     *
     * @param int $year Year value that failed validation.
     *
     * @return self
     */
    public static function yearNotPositive(int $year): self
    {
        return new self($year, 0, 0, 'year must be greater than zero');
    }
}
