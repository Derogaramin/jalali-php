<?php

declare(strict_types=1);

/**
 * Days of the week in the Solar Hijri calendar.
 *
 * The week starts on Saturday (Shanbe) and ends on Friday (Jome), matching
 * the convention used in Iran and Afghanistan. Backed integer 0 represents
 * Saturday and 6 represents Friday, which matches the value returned by
 * PHP's native `date('w')` (where 0 = Sunday) re-mapped to the Jalali week
 * through `($gregorianWday == 6) ? 0 : $gregorianWday + 1`.
 */

namespace Jalali\Calendar;

enum JalaliWeekday: int
{
    case Saturday  = 0;
    case Sunday    = 1;
    case Monday    = 2;
    case Tuesday   = 3;
    case Wednesday = 4;
    case Thursday  = 5;
    case Friday    = 6;

    /**
     * Full Persian name of the weekday (e.g. "یکشنبه").
     *
     * @return string
     */
    public function fullName(): string
    {
        return match ($this) {
            self::Saturday  => 'شنبه',
            self::Sunday    => 'یکشنبه',
            self::Monday    => 'دوشنبه',
            self::Tuesday   => 'سه شنبه',
            self::Wednesday => 'چهارشنبه',
            self::Thursday  => 'پنجشنبه',
            self::Friday    => 'جمعه',
        };
    }

    /**
     * Single-letter Persian abbreviation of the weekday (e.g. "ش").
     *
     * @return string
     */
    public function shortName(): string
    {
        return match ($this) {
            self::Saturday  => 'ش',
            self::Sunday    => 'ی',
            self::Monday    => 'د',
            self::Tuesday   => 'س',
            self::Wednesday => 'چ',
            self::Thursday  => 'پ',
            self::Friday    => 'ج',
        };
    }

    /**
     * Convert a Gregorian weekday (0 = Sunday, 6 = Saturday) into the
     * matching JalaliWeekday (0 = Saturday, 6 = Friday).
     *
     * @param int $gregorianWday Weekday index as returned by PHP's date('w').
     *
     * @return self
     */
    public static function fromGregorianWday(int $gregorianWday): self
    {
        // Saturday (gregorian 6) maps to 0, otherwise shift by +1.
        $value = ($gregorianWday === 6) ? 0 : $gregorianWday + 1;
        return self::from($value);
    }

    /**
     * Whether the day is part of the Iranian weekend (Thursday and Friday).
     *
     * @return bool
     */
    public function isWeekend(): bool
    {
        return $this === self::Thursday || $this === self::Friday;
    }
}
