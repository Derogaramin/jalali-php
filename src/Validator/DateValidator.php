<?php

declare(strict_types=1);

/**
 * Validates Jalali date triples against the calendar rules.
 *
 * The validator replaces the original `jcheckdate()` helper with a
 * richer {@see ValidationResult} that exposes a typed {@see InvalidReason}
 * so callers can branch on the specific failure mode.
 *
 * The class is stateless and pure: every public method returns its result
 * without mutating any internal state.
 */

namespace Jalali\Validator;

use Jalali\Calendar\JalaliMonth;
use Jalali\Calendar\LeapYearChecker;

final class DateValidator
{
    /**
     * Validate a (year, month, day) triple.
     *
     * @param int $year  Jalali year.
     * @param int $month Jalali month.
     * @param int $day   Jalali day.
     *
     * @return ValidationResult
     */
    public function validate(int $year, int $month, int $day): ValidationResult
    {
        if ($year < 1) {
            return ValidationResult::invalid($year, $month, $day, InvalidReason::YearNotPositive);
        }
        if ($month < 1 || $month > 12) {
            return ValidationResult::invalid($year, $month, $day, InvalidReason::MonthOutOfRange);
        }
        if ($day < 1) {
            return ValidationResult::invalid($year, $month, $day, InvalidReason::DayBelowMinimum);
        }
        $monthEnum = JalaliMonth::from($month);
        $maxDay = $monthEnum->daysInMonth($year);
        if ($day > $maxDay) {
            return ValidationResult::invalid($year, $month, $day, InvalidReason::DayExceedsMaximum, $maxDay);
        }
        return ValidationResult::valid($year, $month, $day);
    }

    /**
     * Boolean shortcut for callers that do not need the reason.
     *
     * @param int $year  Jalali year.
     * @param int $month Jalali month.
     * @param int $day   Jalali day.
     *
     * @return bool
     */
    public function isValid(int $year, int $month, int $day): bool
    {
        return $this->validate($year, $month, $day)->valid;
    }

    /**
     * Validate and throw when invalid. Useful when the caller wants to
     * short-circuit on the first invalid input.
     *
     * @param int $year  Jalali year.
     * @param int $month Jalali month.
     * @param int $day   Jalali day.
     *
     * @return void
     *
     * @throws \Jalali\Exception\InvalidDateException When the date is invalid.
     */
    public function ensureValid(int $year, int $month, int $day): void
    {
        $result = $this->validate($year, $month, $day);
        if (!$result->valid) {
            throw match ($result->reason) {
                InvalidReason::YearNotPositive  => \Jalali\Exception\InvalidDateException::yearNotPositive($year),
                InvalidReason::MonthOutOfRange  => \Jalali\Exception\InvalidDateException::monthOutOfRange($month),
                InvalidReason::DayBelowMinimum,
                InvalidReason::DayExceedsMaximum => \Jalali\Exception\InvalidDateException::dayOverflow(
                    $year,
                    $month,
                    $day,
                    $result->maxDay ?? 0,
                ),
                default => new \Jalali\Exception\JalaliException('unknown validation failure'),
            };
        }
    }

    /**
     * Return the maximum allowed day for a given year/month, accounting
     * for leap years. Mirrors the calculation performed internally by
     * the validator and exposed as a convenience helper.
     *
     * @param int $year  Jalali year.
     * @param int $month Jalali month.
     *
     * @return int|null Null when the month is out of range, otherwise the
     *                  maximum allowed day (29..31).
     */
    public function maxDay(int $year, int $month): ?int
    {
        if ($month < 1 || $month > 12) {
            return null;
        }
        if ($month <= 6) {
            return 31;
        }
        if ($month < 12) {
            return 30;
        }
        return LeapYearChecker::isLeap($year) ? 30 : 29;
    }
}
