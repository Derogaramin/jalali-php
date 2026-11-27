<?php

declare(strict_types=1);

/**
 * Persian lexical translator for Jalali date components.
 *
 * Replaces the original `jdate_words()` helper with a stateless service
 * implementing {@see WordifierInterface}. Supports month names (full,
 * short, zodiac), weekday names (full and short), animal-year symbols,
 * seasons, day-of-month cardinals (1..31), and spelled-out 2-or-4-digit
 * year cardinals.
 *
 * The spelled-out year logic preserves the original heuristics so the
 * output is byte-for-byte compatible with what users of the legacy
 * helper expect.
 */

namespace Jalali\Wordifier;

use Jalali\Calendar\JalaliAnimal;
use Jalali\Calendar\JalaliMonth;
use Jalali\Calendar\JalaliSeason;
use Jalali\Calendar\JalaliWeekday;
use Jalali\Exception\JalaliException;

final class JalaliWordifier implements WordifierInterface
{
    /** Persian cardinal names for the days of a month, 1..31. */
    private const array DAY_CARDINALS = [
        'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه', 'ده',
        'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده', 'بیست',
        'بیست و یک', 'بیست و دو', 'بیست و سه', 'بیست و چهار', 'بیست و پنج', 'بیست و شش', 'بیست و هفت', 'بیست و هشت', 'بیست و نه', 'سی',
        'سی و یک',
    ];

    /** Persian names for the teens 10..19 used by the year-spelling routine. */
    private const array TEENS = [
        'ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده',
    ];

    /** Persian names for the tens multiples 20, 30, ..., 90. */
    private const array TENS = [
        '', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود',
    ];

    /** Persian names for the units 1..9. */
    private const array UNITS = [
        '', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه',
    ];

    /** Special-case replacements applied to the leading two digits of a 4-digit year. */
    private const array YEAR_CENTURY_FIND = ['12', '13', '14', '19', '20'];
    private const array YEAR_CENTURY_REPLACE = [
        'هزار و دویست', 'هزار و سیصد', 'هزار و چهارصد', 'هزار و نهصد', 'دوهزار',
    ];

    /** {@inheritdoc} */
    public function word(WordType $type, int $value): string
    {
        return match ($type) {
            WordType::Month       => $this->monthName($value),
            WordType::MonthShort  => $this->monthShort($value),
            WordType::MonthZodiac => $this->monthZodiac($value),
            WordType::Weekday     => $this->weekdayName($value),
            WordType::WeekdayShort=> $this->weekdayShort($value),
            WordType::AnimalYear  => $this->animalYear($value),
            WordType::Season      => $this->seasonName($value),
            WordType::Day         => $this->dayCardinal($value),
            WordType::YearCardinal=> $this->yearCardinal($value),
        };
    }

    /** {@inheritdoc} */
    public function batch(array $pairs): array
    {
        $out = [];
        foreach ($pairs as $type => $value) {
            $typeEnum = $type instanceof WordType ? $type : WordType::from((string) $type);
            $out[(string) $typeEnum->value] = $this->word($typeEnum, (int) $value);
        }
        return $out;
    }

    /**
     * Return the full Persian name of a month (1..12).
     *
     * @param int $month Month number.
     *
     * @return string
     */
    private function monthName(int $month): string
    {
        $this->guardRange($month, 1, 12, 'month');
        return JalaliMonth::from($month)->fullName();
    }

    /**
     * Return the short Persian abbreviation of a month (1..12).
     *
     * @param int $month Month number.
     *
     * @return string
     */
    private function monthShort(int $month): string
    {
        $this->guardRange($month, 1, 12, 'month');
        return JalaliMonth::from($month)->shortName();
    }

    /**
     * Return the zodiac name of a month (1..12).
     *
     * @param int $month Month number.
     *
     * @return string
     */
    private function monthZodiac(int $month): string
    {
        $this->guardRange($month, 1, 12, 'month');
        return JalaliMonth::from($month)->zodiacName();
    }

    /**
     * Return the full Persian name of a Jalali weekday (0..6).
     *
     * @param int $wday Jalali weekday index (0=Saturday).
     *
     * @return string
     */
    private function weekdayName(int $wday): string
    {
        $this->guardRange($wday, 0, 6, 'weekday');
        return JalaliWeekday::from($wday)->fullName();
    }

    /**
     * Return the single-letter Persian abbreviation of a weekday (0..6).
     *
     * @param int $wday Jalali weekday index.
     *
     * @return string
     */
    private function weekdayShort(int $wday): string
    {
        $this->guardRange($wday, 0, 6, 'weekday');
        return JalaliWeekday::from($wday)->shortName();
    }

    /**
     * Return the Persian animal-year name for a given year.
     *
     * @param int $year Jalali year.
     *
     * @return string
     */
    private function animalYear(int $year): string
    {
        if ($year < 1) {
            throw JalaliException::format('animal year requires a positive year, got %d', $year);
        }
        return JalaliAnimal::fromYear($year)->fullName();
    }

    /**
     * Return the Persian season name for a given month (1..12).
     *
     * @param int $month Month number.
     *
     * @return string
     */
    private function seasonName(int $month): string
    {
        $this->guardRange($month, 1, 12, 'month');
        return JalaliSeason::fromMonth($month)->fullName();
    }

    /**
     * Return the spelled-out Persian cardinal for a day-of-month (1..31).
     *
     * @param int $day Day number.
     *
     * @return string
     */
    private function dayCardinal(int $day): string
    {
        $this->guardRange($day, 1, 31, 'day');
        return self::DAY_CARDINALS[$day - 1];
    }

    /**
     * Spell out a year or a 2-digit year fragment in Persian.
     *
     * The function accepts values from 0 up to 9999 and produces a fully
     * readable Persian cardinal. The logic mirrors the conventions used
     * by the original library for 2- and 4-digit inputs, while fixing the
     * edge cases for values below 10 (which the legacy algorithm handled
     * inconsistently).
     *
     * @param int $num Year value.
     *
     * @return string
     */
    private function yearCardinal(int $num): string
    {
        if ($num < 0) {
            throw JalaliException::format('year cardinal requires a non-negative value, got %d', $num);
        }
        if ($num === 0) {
            return 'صفر';
        }
        if ($num < 10) {
            return self::UNITS[$num];
        }
        if ($num < 20) {
            return self::TEENS[$num - 10];
        }
        if ($num < 100) {
            $tens = (int) ($num / 10);
            $units = $num % 10;
            $h3 = self::TENS[$tens];
            $h4 = self::UNITS[$units];
            return $units === 0 ? $h3 : $h3 . ' و ' . $h4;
        }

        // 4-digit (or 3-digit) years: century lookup + lower two digits.
        $str = (string) $num;
        $sl = \strlen($str);
        $centuryDigits = \substr($str, 0, $sl - 2);
        $lowerTwo = (int) \substr($str, $sl - 2, 2);

        $century = \str_replace(
            self::YEAR_CENTURY_FIND,
            self::YEAR_CENTURY_REPLACE,
            $centuryDigits,
        );
        if ($century === $centuryDigits && $centuryDigits !== '') {
            // No special-case match: spell out the century as a 2-digit
            // cardinal recursively so non-standard centuries (e.g. "15")
            // still produce readable output.
            $century = $this->yearCardinal((int) $centuryDigits) . '';
        }

        if ($lowerTwo === 0) {
            return (string) $century;
        }
        $lower = $this->yearCardinal($lowerTwo);
        return $century . ' و ' . $lower;
    }

    /**
     * Throw when a value is outside the inclusive range.
     *
     * @param int    $value Value being checked.
     * @param int    $min   Minimum allowed value (inclusive).
     * @param int    $max   Maximum allowed value (inclusive).
     * @param string $name  Human-readable name of the field for the message.
     *
     * @return void
     *
     * @throws JalaliException
     */
    private function guardRange(int $value, int $min, int $max, string $name): void
    {
        if ($value < $min || $value > $max) {
            throw JalaliException::format(
                '%s must be between %d and %d, got %d',
                $name,
                $min,
                $max,
                $value,
            );
        }
    }
}
