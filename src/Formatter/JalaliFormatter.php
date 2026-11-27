<?php

declare(strict_types=1);

/**
 * Renders a Unix timestamp into a localised Persian (Solar Hijri) string
 * using a single-character format template, replacing the legacy
 * `jdate()` helper.
 *
 * The formatter is composed of three collaborators injected at
 * construction time:
 *
 *  - a {@see \Jalali\Converter\ConverterInterface} to translate the
 *    Gregorian decomposition of the timestamp into a Jalali date,
 *  - a {@see \Jalali\Wordifier\WordifierInterface} for the lexical
 *    Persian words (month, weekday, cardinal, season, etc.),
 *  - a {@see \Jalali\Localization\NumberLocalizer} for the optional
 *    ASCII ↔ Persian digit translation of the final output.
 *
 * The class is immutable and stateless after construction.
 */

namespace Jalali\Formatter;

use Jalali\Calendar\JalaliDate;
use Jalali\Calendar\LeapYearChecker;
use Jalali\Converter\ConverterInterface;
use Jalali\Exception\UnknownFormatException;
use Jalali\Localization\NumberLocalizer;
use Jalali\Localization\PersianSeparator;
use Jalali\Wordifier\WordType;
use Jalali\Wordifier\WordifierInterface;

final class JalaliFormatter implements FormatterInterface
{
    /**
     * List of single-character tokens that the formatter hands off to
     * PHP's native `date()` function verbatim. They are not Jalali-
     * specific and behave identically to the original library's
     * behaviour.
     */
    private const array NATIVE_PASSTHROUGH = ['B', 'e', 'g', 'G', 'h', 'I', 'T', 'u', 'Z'];

    /**
     * @param ConverterInterface  $converter       Gregorian ↔ Jalali converter.
     * @param WordifierInterface  $wordifier       Persian lexical translator.
     * @param NumberLocalizer     $numberLocalizer Digit localiser.
     */
    public function __construct(
        private readonly ConverterInterface $converter,
        private readonly WordifierInterface $wordifier,
        private readonly NumberLocalizer $numberLocalizer,
    ) {
    }

    /** {@inheritdoc} */
    public function format(
        string $format,
        ?int $timestamp = null,
        \DateTimeZone|string|null $timezone = null,
        bool $persianDigits = true,
    ): string {
        $ts = $timestamp ?? \time();

        // Save the current default timezone so we can restore it after
        // formatting. This keeps the formatter from polluting global
        // state while still defaulting to Asia/Tehran when the caller
        // does not specify one (matching the original jdf library).
        $previousTz = \date_default_timezone_get();
        try {
            $this->applyTimezone($timezone);

            // Decompose the timestamp with PHP's native date() so we get
            // both the Gregorian calendar parts and the time / timezone
            // parts in a single call. The order of the placeholders is the
            // same as the original library so the indices stay stable.
            $parts = \explode('_', \date('H_i_j_n_O_P_s_w_Y', $ts));
            [$hourStr, $minuteStr, $gDay, $gMonth, $offset, $tzAbbr, $secondStr, $wday, $gYear] = $parts;

            $conversion = $this->converter->gregorianToJalali((int) $gYear, (int) $gMonth, (int) $gDay);
            $jYear = $conversion->targetYear;
            $jMonth = $conversion->targetMonth;
            $jDay = $conversion->targetDay;

            $jalaliDate = JalaliDate::fromParts($jYear, $jMonth, $jDay);
            $doy = $jalaliDate->dayOfYear();
            $kab = LeapYearChecker::isLeap($jYear) ? 1 : 0;

            $output = $this->renderFormat(
                $format,
                $hourStr,
                $minuteStr,
                $secondStr,
                $jalaliDate,
                $doy,
                $kab,
                (int) $wday,
                (string) $offset,
                (string) $tzAbbr,
                $ts,
            );
        } finally {
            \date_default_timezone_set($previousTz);
        }

        return $persianDigits
            ? $this->numberLocalizer->toPersian($output, PersianSeparator::DecimalPersian)
            : $output;
    }

    /**
     * Walk the format string one character at a time, building the
     * rendered output. Backslash escapes the next character, mirroring
     * the original library's behaviour.
     *
     * @param string    $format   Format template.
     * @param string    $hour     Hour 00..23 (padded, as returned by PHP date).
     * @param string    $minute   Minute 00..59 (padded).
     * @param string    $second   Second 00..59 (padded).
     * @param JalaliDate $date    Jalali date value object.
     * @param int       $doy      Zero-based day-of-year index.
     * @param int       $kab      Leap flag (0 or 1).
     * @param int       $wday     Gregorian weekday (0=Sun..6=Sat).
     * @param string    $offset   Timezone offset string from date('O').
     * @param string    $tzAbbr   Timezone abbreviation from date('P').
     * @param int       $ts       Original Unix timestamp.
     *
     * @return string
     */
    private function renderFormat(
        string $format,
        string $hour,
        string $minute,
        string $second,
        JalaliDate $date,
        int $doy,
        int $kab,
        int $wday,
        string $offset,
        string $tzAbbr,
        int $ts,
    ): string {
        $length = \strlen($format);
        $output = '';
        $jYear = $date->year;
        $jMonth = $date->month;
        $jDay = $date->day;

        // Jalali weekday: Saturday=0..Friday=6 (re-mapped from Gregorian).
        $jalaliWday = ($wday === 6) ? 0 : $wday + 1;

        for ($i = 0; $i < $length; $i++) {
            $char = $format[$i];

            if ($char === '\\') {
                $output .= $format[$i + 1] ?? '';
                $i++;
                continue;
            }

            $token = FormatToken::fromChar($char);
            if ($token === null) {
                if (\in_array($char, self::NATIVE_PASSTHROUGH, true)) {
                    $output .= \date($char, $ts);
                } else {
                    $output .= $char;
                }
                continue;
            }

            $output .= $this->renderToken(
                $token,
                $hour,
                $minute,
                $second,
                $date,
                $doy,
                $kab,
                $jalaliWday,
                $offset,
                $tzAbbr,
                $ts,
            );
        }
        return $output;
    }

    /**
     * Render a single resolved token. Kept as a private method so the
     * renderFormat loop stays readable.
     *
     * @return string|int
     */
    private function renderToken(
        FormatToken $token,
        string $hour,
        string $minute,
        string $second,
        JalaliDate $date,
        int $doy,
        int $kab,
        int $jalaliWday,
        string $offset,
        string $tzAbbr,
        int $ts,
    ): string|int {
        $jYear = $date->year;
        $jMonth = $date->month;
        $jDay = $date->day;
        $hourInt = (int) $hour;

        return match ($token) {
            FormatToken::DayPadded       => $jDay < 10 ? '0' . $jDay : (string) $jDay,
            FormatToken::DayNoPad        => (string) $jDay,
            FormatToken::DayCardinal     => $this->wordifier->word(WordType::Day, $jDay),
            FormatToken::ShortWeekday    => $this->wordifier->word(WordType::WeekdayShort, $jalaliWday),
            FormatToken::FullWeekday     => $this->wordifier->word(WordType::Weekday, $jalaliWday),
            FormatToken::IsoWeekday      => (string) ($jalaliWday + 1),
            FormatToken::WeekdayIndex    => (string) $jalaliWday,
            FormatToken::DayOfYear       => (string) $doy,
            FormatToken::DaySuffix       => 'ام',
            FormatToken::DaysInMonth     => (string) $date->monthEnum()->daysInMonth($jYear),
            FormatToken::DayOfYearPercent => (string) (int) ($doy / ($kab + 365.24) * 1000 / 10),
            FormatToken::DayOfYearRemainingPercent => (string) (100 - (int) ($doy / ($kab + 365.24) * 1000 / 10)),
            FormatToken::DaysRemainingInYear => (string) ($kab + 364 - $doy),
            FormatToken::MonthPadded      => $jMonth > 9 ? (string) $jMonth : '0' . $jMonth,
            FormatToken::MonthNoPad       => (string) $jMonth,
            FormatToken::MonthNameFull    => $this->wordifier->word(WordType::Month, $jMonth),
            FormatToken::MonthNameShort   => $this->wordifier->word(WordType::MonthShort, $jMonth),
            FormatToken::MonthZodiac      => $this->wordifier->word(WordType::MonthZodiac, $jMonth),
            FormatToken::SeasonNumber     => (string) ((int) ($jMonth / 3.1) + 1),
            FormatToken::SeasonName       => $this->wordifier->word(WordType::Season, $jMonth),
            FormatToken::Year4            => (string) $jYear,
            FormatToken::Year2            => \substr((string) $jYear, -2),
            FormatToken::Century          => (string) (int) (($jYear + 99) / 100),
            FormatToken::LeapFlag         => (string) $kab,
            FormatToken::IsoYear          => $this->computeIsoYear($jalaliWday, $doy, $kab, $jYear),
            FormatToken::YearCardinal     => $this->wordifier->word(WordType::YearCardinal, $jYear),
            FormatToken::YearShortCardinal=> $this->wordifier->word(WordType::YearCardinal, $jYear % 100),
            FormatToken::AnimalYear       => $this->wordifier->word(WordType::AnimalYear, $jYear),
            FormatToken::Hour24           => $hour,
            FormatToken::Minute           => $minute,
            FormatToken::Second           => $second,
            FormatToken::MeridiemShort    => $hourInt < 12 ? 'ق.ظ' : 'ب.ظ',
            FormatToken::MeridiemFull     => $hourInt < 12 ? 'قبل از ظهر' : 'بعد از ظهر',
            FormatToken::Timestamp        => (string) $ts,
            FormatToken::WeekOfYear       => $date->weekOfYear(),
            FormatToken::TimezoneOffset   => $offset,
            FormatToken::TimezoneAbbr     => $tzAbbr,
            FormatToken::CompositeIso     => \sprintf(
                '%d/%d/%d ،%s:%s:%s %s',
                $jYear,
                $jMonth,
                $jDay,
                $hour,
                $minute,
                $second,
                $tzAbbr,
            ),
            FormatToken::CompositeRfc     => $this->renderRfc(
                $hour,
                $minute,
                $second,
                $offset,
                $jalaliWday,
                $jDay,
                $jMonth,
                $jYear,
            ),
        };
    }

    /**
     * Compute the ISO-8601 style year for the `o` token, matching the
     * original library's heuristic.
     *
     * @param int $jalaliWday Jalali weekday.
     * @param int $doy        Day of year.
     * @param int $kab        Leap flag.
     * @param int $jYear      Jalali year.
     *
     * @return string
     */
    private function computeIsoYear(int $jalaliWday, int $doy, int $kab, int $jYear): string
    {
        $dny = 364 + $kab - $doy;
        if ($jalaliWday > ($doy + 3) && $doy < 3) {
            return (string) ($jYear - 1);
        }
        if ((3 - $dny) > $jalaliWday && $dny < 3) {
            return (string) ($jYear + 1);
        }
        return (string) $jYear;
    }

    /**
     * Render the RFC 2822-style composite stamp used by the `r` token.
     *
     * @return string
     */
    private function renderRfc(
        string $hour,
        string $minute,
        string $second,
        string $offset,
        int $jalaliWday,
        int $jDay,
        int $jMonth,
        int $jYear,
    ): string {
        $weekdayName = $this->wordifier->word(WordType::Weekday, $jalaliWday);
        $monthName   = $this->wordifier->word(WordType::Month, $jMonth);
        return \sprintf(
            '%s:%s:%s %s %s، %d %s %d',
            $hour,
            $minute,
            $second,
            $offset,
            $weekdayName,
            $jDay,
            $monthName,
            $jYear,
        );
    }

    /**
     * Apply the supplied timezone to PHP's default timezone setting.
     *
     * When $timezone is null the formatter defaults to Asia/Tehran
     * (UTC+03:30), matching the behaviour of the original jdf library
     * where the $time_zone parameter defaulted to 'Asia/Tehran'. The
     * special string 'local' skips the override and keeps whatever
     * PHP's current default is.
     *
     * The caller is responsible for saving and restoring the previous
     * timezone around the formatting call.
     *
     * @param \DateTimeZone|string|null $timezone Timezone to apply.
     *
     * @return void
     */
    private function applyTimezone(\DateTimeZone|string|null $timezone): void
    {
        if ($timezone === null) {
            \date_default_timezone_set('Asia/Tehran');
            return;
        }
        if (is_string($timezone) && $timezone === 'local') {
            return;
        }
        if ($timezone instanceof \DateTimeZone) {
            \date_default_timezone_set($timezone->getName());
            return;
        }
        \date_default_timezone_set($timezone === '' ? 'Asia/Tehran' : $timezone);
    }
}
