<?php

declare(strict_types=1);

/**
 * Categorises the different kinds of "word" output the Jalali wordifier
 * can produce.
 *
 * The enum centralises the previously string-keyed options accepted by
 * the original `jdate_words()` helper. Each case maps to a specific
 * Persian lexical category (year, month name, weekday name, etc.) so
 * callers can request a particular kind of word without typing magic
 * strings.
 */

namespace Jalali\Wordifier;

enum WordType: string
{
    /** Full Persian name of a month (Farvardin..Esfand). */
    case Month = 'mm';
    /** Short Persian abbreviation of a month. */
    case MonthShort = 'km';
    /** Zodiac name associated with a month. */
    case MonthZodiac = 'mb';
    /** Persian name of a weekday (Saturday..Friday). */
    case Weekday = 'rh';
    /** Single-letter weekday abbreviation. */
    case WeekdayShort = 'kh';
    /** Persian name of the animal of the 12-year cycle for a year. */
    case AnimalYear = 'sh';
    /** Persian name of the season for a month. */
    case Season = 'ff';
    /** Spelled-out Persian cardinal for a day-of-month (1..31). */
    case Day = 'rr';
    /** Spelled-out Persian cardinal for a 2-or-4-digit year fragment. */
    case YearCardinal = 'ss';
}
