<?php

declare(strict_types=1);

/**
 * Domain model representing a timestamp decomposed into its Jalali
 * calendar parts together with the time-of-day components.
 *
 * The model is the canonical "data" layer of the MVC triad: it holds
 * no formatting logic and no presentation concerns. Controllers build
 * it from a Unix timestamp using the converter and pass it to views
 * for rendering.
 */

namespace Jalali\Models;

use Jalali\Calendar\JalaliDate;
use Jalali\Calendar\JalaliSeason;
use Jalali\Calendar\JalaliAnimal;
use Jalali\Calendar\JalaliWeekday;
use Jalali\Calendar\LeapYearChecker;

final readonly class JalaliDateModel
{
    /**
     * @param int          $timestamp   Unix timestamp the model was built from.
     * @param int          $year        Jalali year.
     * @param int          $month       Jalali month (1..12).
     * @param int          $day         Jalali day.
     * @param int          $hour        Hour 0..23.
     * @param int          $minute      Minute 0..59.
     * @param int          $second      Second 0..59.
     * @param int          $dayOfYear   Zero-based day-of-year index.
     * @param int          $weekday     Jalali weekday (0=Sat..6=Fri).
     * @param bool         $isLeap      Whether the year is a leap year.
     * @param string       $timezoneName Timezone name active when decomposing.
     * @param string       $offset      Timezone offset string (e.g. "+0330").
     * @param string       $tzAbbr      Timezone abbreviation (e.g. "IRST").
     */
    public function __construct(
        public int $timestamp,
        public int $year,
        public int $month,
        public int $day,
        public int $hour,
        public int $minute,
        public int $second,
        public int $dayOfYear,
        public int $weekday,
        public bool $isLeap,
        public string $timezoneName,
        public string $offset,
        public string $tzAbbr,
    ) {
    }

    /**
     * Build a {@see JalaliDate} value object from the year/month/day
     * triple of the model.
     *
     * @return JalaliDate
     */
    public function toDate(): JalaliDate
    {
        return JalaliDate::fromParts($this->year, $this->month, $this->day);
    }

    /**
     * @return JalaliWeekday
     */
    public function weekdayEnum(): JalaliWeekday
    {
        return JalaliWeekday::from($this->weekday);
    }

    /**
     * @return JalaliSeason
     */
    public function season(): JalaliSeason
    {
        return JalaliSeason::fromMonth($this->month);
    }

    /**
     * @return JalaliAnimal
     */
    public function animal(): JalaliAnimal
    {
        return JalaliAnimal::fromYear($this->year);
    }

    /**
     * Total number of days in the model's year (365 or 366).
     *
     * @return int
     */
    public function daysInYear(): int
    {
        return LeapYearChecker::daysInYear($this->year);
    }

    /**
     * Number of days remaining in the year after the current day.
     *
     * @return int
     */
    public function daysRemainingInYear(): int
    {
        return $this->daysInYear() - $this->dayOfYear - 1;
    }
}
