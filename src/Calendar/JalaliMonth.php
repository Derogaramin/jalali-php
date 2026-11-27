<?php

declare(strict_types=1);

/**
 * Enumeration of the twelve months of the Solar Hijri (Jalali) calendar.
 *
 * Backed integers are aligned with the natural 1-based month numbering used
 * throughout the library and the original library: 1 = Farvardin,
 * 12 = Esfand. Each month exposes its Persian full name, short name and
 * the number of days it contains in a given year (the 12th month length
 * depends on whether the year is leap).
 */

namespace Jalali\Calendar;

enum JalaliMonth: int
{
    case Farvardin = 1;
    case Ordibehesht = 2;
    case Khordad = 3;
    case Tir = 4;
    case Mordad = 5;
    case Shahrivar = 6;
    case Mehr = 7;
    case Aban = 8;
    case Azar = 9;
    case Dey = 10;
    case Bahman = 11;
    case Esfand = 12;

    /**
     * Full Persian name of the month.
     *
     * @return string
     */
    public function fullName(): string
    {
        return match ($this) {
            self::Farvardin  => 'فروردین',
            self::Ordibehesht => 'اردیبهشت',
            self::Khordad    => 'خرداد',
            self::Tir        => 'تیر',
            self::Mordad     => 'مرداد',
            self::Shahrivar  => 'شهریور',
            self::Mehr       => 'مهر',
            self::Aban       => 'آبان',
            self::Azar       => 'آذر',
            self::Dey        => 'دی',
            self::Bahman     => 'بهمن',
            self::Esfand     => 'اسفند',
        };
    }

    /**
     * Short Persian abbreviation used in compact format strings.
     *
     * @return string
     */
    public function shortName(): string
    {
        return match ($this) {
            self::Farvardin  => 'فر',
            self::Ordibehesht => 'ار',
            self::Khordad    => 'خر',
            self::Tir        => 'تی',
            self::Mordad     => 'مر',
            self::Shahrivar  => 'شه',
            self::Mehr       => 'مه',
            self::Aban       => 'آب',
            self::Azar       => 'آذ',
            self::Dey        => 'دی',
            self::Bahman     => 'به',
            self::Esfand     => 'اس',
        };
    }

    /**
     * The zodiac sign associated with the month in the classical Persian
     * astrological tradition.
     *
     * @return string
     */
    public function zodiacName(): string
    {
        return match ($this) {
            self::Farvardin  => 'حمل',
            self::Ordibehesht => 'ثور',
            self::Khordad    => 'جوزا',
            self::Tir        => 'سرطان',
            self::Mordad     => 'اسد',
            self::Shahrivar  => 'سنبله',
            self::Mehr       => 'میزان',
            self::Aban       => 'عقرب',
            self::Azar       => 'قوس',
            self::Dey        => 'جدی',
            self::Bahman     => 'دلو',
            self::Esfand     => 'حوت',
        };
    }

    /**
     * Whether the month belongs to the first half of the year (days are
     * always 31 in months 1..6).
     *
     * @return bool
     */
    public function isFirstHalf(): bool
    {
        return $this->value <= 6;
    }

    /**
     * Number of days the month has in a given Jalali year. Months 1..6 have
     * 31 days, months 7..11 have 30 days, and month 12 has 29 days (or 30
     * when the year is leap).
     *
     * @param int $year Jalali year, required only because Esfand depends on
     *                  the leap-year status of the year.
     *
     * @return int
     */
    public function daysInMonth(int $year): int
    {
        if ($this->isFirstHalf()) {
            return 31;
        }
        if ($this === self::Esfand) {
            return LeapYearChecker::isLeap($year) ? 30 : 29;
        }
        return 30;
    }

    /**
     * The astronomical season (Bahar, Tabestan, Paeyz, Zemestan) this month
     * belongs to. Spring: months 1..3, Summer: 4..6, Autumn: 7..9,
     * Winter: 10..12.
     *
     * @return JalaliSeason
     */
    public function season(): JalaliSeason
    {
        return JalaliSeason::from((int) \ceil($this->value / 3));
    }
}
