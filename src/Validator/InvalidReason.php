<?php

declare(strict_types=1);

/**
 * Reason codes describing why a Jalali date failed validation.
 *
 * The enum replaces the original boolean return value of `jcheckdate()`
 * with a richer vocabulary so callers can show the user a precise error
 * message or programmatically route the failure to the right handler.
 */

namespace Jalali\Validator;

enum InvalidReason: int
{
    /** Year must be greater than zero. */
    case YearNotPositive = 1;
    /** Month must be between 1 and 12. */
    case MonthOutOfRange = 2;
    /** Day must be at least 1. */
    case DayBelowMinimum = 3;
    /** Day exceeds the maximum allowed for the given month/year. */
    case DayExceedsMaximum = 4;

    /**
     * Human-readable description of the reason.
     *
     * @return string
     */
    public function description(): string
    {
        return match ($this) {
            self::YearNotPositive  => 'year must be greater than zero',
            self::MonthOutOfRange  => 'month must be between 1 and 12',
            self::DayBelowMinimum  => 'day must be at least 1',
            self::DayExceedsMaximum => 'day exceeds the maximum allowed for the given month/year',
        };
    }
}
