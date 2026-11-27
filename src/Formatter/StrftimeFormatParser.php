<?php

declare(strict_types=1);

/**
 * Renders a Unix timestamp into a localised Persian (Solar Hijri) string
 * using a `strftime()`-style format template (with `%X` placeholders),
 * replacing the legacy `jstrftime()` helper.
 *
 * The parser walks the template looking for `%` followed by a recognised
 * token character. Anything not introduced by `%` is emitted verbatim.
 * A literal `%` is produced with `%%`, and `\n` / `\t` style escapes are
 * available through `%n` and `%t`.
 */

namespace Jalali\Formatter;

use Jalali\Calendar\JalaliDate;
use Jalali\Calendar\LeapYearChecker;
use Jalali\Converter\ConverterInterface;
use Jalali\Localization\NumberLocalizer;
use Jalali\Localization\PersianSeparator;
use Jalali\Wordifier\WordType;
use Jalali\Wordifier\WordifierInterface;

final class StrftimeFormatParser implements FormatterInterface
{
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

        // Save / restore the default timezone so the formatter does not
        // pollute global state while still defaulting to Asia/Tehran
        // when no timezone is explicitly supplied.
        $previousTz = \date_default_timezone_get();
        try {
            $this->applyTimezone($timezone);

            $parts = \explode('_', \date('h_H_i_j_n_s_w_Y', $ts));
            [$hour12, $hour24, $minute, $gDay, $gMonth, $second, $wday, $gYear] = $parts;

            $conversion = $this->converter->gregorianToJalali((int) $gYear, (int) $gMonth, (int) $gDay);
            $jYear = $conversion->targetYear;
            $jMonth = $conversion->targetMonth;
            $jDay = $conversion->targetDay;

            $date = JalaliDate::fromParts($jYear, $jMonth, $jDay);
            $doy = $date->dayOfYear();
            $kab = LeapYearChecker::isLeap($jYear) ? 1 : 0;
            $jalaliWday = ((int) $wday === 6) ? 0 : (int) $wday + 1;

            $output = $this->renderFormat(
                $format,
                (int) $hour12,
                (int) $hour24,
                (int) $minute,
                (int) $second,
                $date,
                $doy,
                $kab,
                $jalaliWday,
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
     * Walk the template character by character, dispatching tokens that
     * follow a `%` to the matching renderer.
     *
     * @return string
     */
    private function renderFormat(
        string $format,
        int $hour12,
        int $hour24,
        int $minute,
        int $second,
        JalaliDate $date,
        int $doy,
        int $kab,
        int $jalaliWday,
        int $ts,
    ): string {
        $length = \strlen($format);
        $output = '';
        for ($i = 0; $i < $length; $i++) {
            $char = $format[$i];
            if ($char !== '%') {
                $output .= $char;
                continue;
            }
            $next = $format[$i + 1] ?? '';
            $i++;
            if ($next === '') {
                $output .= '%';
                break;
            }
            $token = StrftimeToken::fromChar($next);
            if ($token === null) {
                $output .= $next;
                continue;
            }
            $output .= $this->renderToken(
                $token,
                $hour12,
                $hour24,
                $minute,
                $second,
                $date,
                $doy,
                $kab,
                $jalaliWday,
                $ts,
            );
        }
        return $output;
    }

    /**
     * @return string
     */
    private function renderToken(
        StrftimeToken $token,
        int $hour12,
        int $hour24,
        int $minute,
        int $second,
        JalaliDate $date,
        int $doy,
        int $kab,
        int $jalaliWday,
        int $ts,
    ): string {
        $jYear = $date->year;
        $jMonth = $date->month;
        $jDay = $date->day;

        return match ($token) {
            StrftimeToken::ShortWeekdayName => $this->wordifier->word(WordType::WeekdayShort, $jalaliWday),
            StrftimeToken::FullWeekdayName  => $this->wordifier->word(WordType::Weekday, $jalaliWday),
            StrftimeToken::DayPadded        => $jDay < 10 ? '0' . $jDay : (string) $jDay,
            StrftimeToken::DaySpacePadded   => $jDay < 10 ? ' ' . $jDay : (string) $jDay,
            StrftimeToken::DayOfYearPadded  => \str_pad((string) ($doy + 1), 3, '0', STR_PAD_LEFT),
            StrftimeToken::IsoWeekday       => (string) ($jalaliWday + 1),
            StrftimeToken::WeekdayIndex     => (string) $jalaliWday,
            StrftimeToken::WeekOfYearFirstSunday => $this->weekOfYearFirstSunday($jalaliWday, $doy),
            StrftimeToken::WeekOfYearIso         => $date->weekOfYear(),
            StrftimeToken::WeekOfYearFirstMonday => $this->weekOfYearFirstMonday($jalaliWday, $doy),
            StrftimeToken::MonthAbbr       => $this->wordifier->word(WordType::MonthShort, $jMonth),
            StrftimeToken::MonthAbbrAlt    => $this->wordifier->word(WordType::MonthShort, $jMonth),
            StrftimeToken::MonthFull       => $this->wordifier->word(WordType::Month, $jMonth),
            StrftimeToken::MonthPadded     => $jMonth > 9 ? (string) $jMonth : '0' . $jMonth,
            StrftimeToken::CenturyPadded   => $this->paddedCentury($jYear),
            StrftimeToken::IsoYear2        => \substr($this->computeIsoYear($jalaliWday, $doy, $kab, $jYear), -2),
            StrftimeToken::IsoYear4        => $this->computeIsoYear($jalaliWday, $doy, $kab, $jYear),
            StrftimeToken::Year2           => \substr((string) $jYear, -2),
            StrftimeToken::Year4           => (string) $jYear,
            StrftimeToken::Hour24          => $this->padded2($hour24),
            StrftimeToken::Hour12          => $this->padded2($hour12),
            StrftimeToken::Hour12Space     => $hour12 > 9 ? (string) $hour12 : ' ' . (int) $hour12,
            StrftimeToken::Minute          => $this->padded2($minute),
            StrftimeToken::MeridiemFull    => $hour24 < 12 ? 'قبل از ظهر' : 'بعد از ظهر',
            StrftimeToken::MeridiemShort   => $hour24 < 12 ? 'ق.ظ' : 'ب.ظ',
            StrftimeToken::CompositeTime12 => \sprintf(
                '%d:%d:%d %s',
                $hour12,
                $minute,
                $second,
                $hour24 < 12 ? 'قبل از ظهر' : 'بعد از ظهر',
            ),
            StrftimeToken::CompositeTime24Short => $this->padded2($hour24) . ':' . $this->padded2($minute),
            StrftimeToken::Second          => $this->padded2($second),
            StrftimeToken::CompositeTime24 => \sprintf('%s:%s:%s', $this->padded2($hour24), $this->padded2($minute), $this->padded2($second)),
            StrftimeToken::CompositeTime12NoMer => \sprintf('%d:%d:%d', $hour12, $minute, $second),
            StrftimeToken::TimezoneOffset  => \date('O', $ts),
            StrftimeToken::TimezoneAbbr    => \date('T', $ts),
            StrftimeToken::CompositeStamp  => $this->renderComposite($hour24, $minute, $second, $jalaliWday, $jDay, $jMonth, $jYear, $ts),
            StrftimeToken::DateStampSlash  => \sprintf('%s/%s/%s', \substr((string) $jYear, -2), $this->padded2($jMonth), $this->padded2($jDay)),
            StrftimeToken::DateStampDash   => \sprintf('%d-%s-%s', $jYear, $this->padded2($jMonth), $this->padded2($jDay)),
            StrftimeToken::Timestamp       => (string) $ts,
            StrftimeToken::DateStampSlash2 => \sprintf('%s/%s/%s', \substr((string) $jYear, -2), $this->padded2($jMonth), $this->padded2($jDay)),
            StrftimeToken::Newline         => "\n",
            StrftimeToken::Tab             => "\t",
            StrftimeToken::Percent         => '%',
        };
    }

    /**
     * @param int $value Numeric value to render with a leading zero.
     *
     * @return string
     */
    private function padded2(int $value): string
    {
        return $value < 10 ? '0' . $value : (string) $value;
    }

    /**
     * @param int $jYear
     *
     * @return string
     */
    private function paddedCentury(int $jYear): string
    {
        $tmp = (int) ($jYear / 100);
        return $tmp > 9 ? (string) $tmp : '0' . $tmp;
    }

    /**
     * Compute the ISO year (4-digit) using the same heuristic as the
     * jdate formatter.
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
     * @return string
     */
    private function weekOfYearFirstSunday(int $jalaliWday, int $doy): string
    {
        $avs = (($jalaliWday < 5) ? $jalaliWday + 2 : $jalaliWday - 5) - ($doy % 7);
        if ($avs < 0) {
            $avs += 7;
        }
        $num = (int) (($doy + $avs) / 7) + 1;
        if ($avs > 3 || $avs === 1) {
            $num--;
        }
        return $num < 10 ? '0' . $num : (string) $num;
    }

    /**
     * @return string
     */
    private function weekOfYearFirstMonday(int $jalaliWday, int $doy): string
    {
        $avs = $jalaliWday - ($doy % 7);
        if ($avs < 0) {
            $avs += 7;
        }
        $num = (int) (($doy + $avs) / 7) + 1;
        if ($avs > 3) {
            $num--;
        }
        return $num < 10 ? '0' . $num : (string) $num;
    }

    /**
     * @return string
     */
    private function renderComposite(
        int $hour24,
        int $minute,
        int $second,
        int $jalaliWday,
        int $jDay,
        int $jMonth,
        int $jYear,
        int $ts,
    ): string {
        $weekdayName = $this->wordifier->word(WordType::Weekday, $jalaliWday);
        $monthName   = $this->wordifier->word(WordType::Month, $jMonth);
        return \sprintf(
            '%s:%s:%s %s %s، %d %s %d',
            $this->padded2($hour24),
            $this->padded2($minute),
            $this->padded2($second),
            \date('P', $ts),
            $weekdayName,
            $jDay,
            $monthName,
            $jYear,
        );
    }

    /**
     * Apply the supplied timezone, mirroring the JalaliFormatter.
     *
     * When $timezone is null the parser defaults to Asia/Tehran
     * (UTC+03:30), matching the behaviour of the original jdf library.
     * The special string 'local' keeps PHP's current default.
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
