<?php

declare(strict_types=1);

/**
 * Concrete converter implementing the Solar Hijri <-> Gregorian translation
 * using the algorithm published with the original library.
 *
 * The algorithm is built on a 33-year cycle approximation of the Solar
 * Hijri calendar and the standard 400-year Gregorian cycle. Days are
 * counted from a fixed epoch and decomposed back into year/month/day
 * pairs. The class is stateless and thread-safe.
 *
 * Reference constants (preserved from the original implementation):
 *   355666 = 355746 - 79 - 1   // days from Gregorian epoch to Jalali epoch
 *   355668 = 355746 - 79 + 1
 *   12053  = (365 * 33) + (32 / 4)   // 33-year cycle plus leap correction
 *   1461   = (365 * 4) + 1            // 4-year Gregorian sub-cycle
 *   146097 = (365 * 400) + (400/4) - (400/100) + (400/400)   // 400-year cycle
 */

namespace Jalali\Converter;

use Jalali\Exception\ConversionException;

final class JalaliGregorianConverter implements ConverterInterface
{
    /** Days accumulated at the start of each Gregorian month in a non-leap year. */
    private const array GREGORIAN_CUMULATIVE = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];

    /** Days accumulated at the start of each Gregorian month with January, February, etc. */
    private const array GREGORIAN_MONTH_LENGTHS = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];

    /** {@inheritdoc} */
    public function gregorianToJalali(int $gy, int $gm, int $gd): ConversionResult
    {
        if ($gm < 1 || $gm > 12 || $gd < 1) {
            throw ConversionException::for('to_jalali', 'invalid Gregorian date', [$gy, $gm, $gd]);
        }
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $cumulative = self::GREGORIAN_CUMULATIVE[$gm - 1];
        $days = 355666
            + (365 * $gy)
            + (int) (($gy2 + 3) / 4)
            - (int) (($gy2 + 99) / 100)
            + (int) (($gy2 + 399) / 400)
            + $gd
            + $cumulative;

        $jy = -1595 + (33 * (int) ($days / 12053));
        $days %= 12053;
        $jy += 4 * (int) ($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + (int) ($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int) (($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return new ConversionResult($gy, $gm, $gd, $jy, $jm, $jd, 'to_jalali');
    }

    /** {@inheritdoc} */
    public function jalaliToGregorian(int $jy, int $jm, int $jd): ConversionResult
    {
        if ($jm < 1 || $jm > 12 || $jd < 1) {
            throw ConversionException::for('to_gregorian', 'invalid Jalali date', [$jy, $jm, $jd]);
        }
        $jyShifted = $jy + 1595;
        $monthOffset = ($jm < 7) ? ($jm - 1) * 31 : (($jm - 7) * 30) + 186;
        $days = -355668
            + (365 * $jyShifted)
            + ((int) ($jyShifted / 33)) * 8
            + (int) ((($jyShifted % 33) + 3) / 4)
            + $jd
            + $monthOffset;

        $gy = 400 * (int) ($days / 146097);
        $days %= 146097;
        if ($days > 36524) {
            --$days;
            $gy += 100 * (int) ($days / 36524);
            $days %= 36524;
            if ($days >= 365) {
                $days++;
            }
        }
        $gy += 4 * (int) ($days / 1461);
        $days %= 1461;
        if ($days > 365) {
            $gy += (int) (($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        $gd = $days + 1;
        $monthLengths = self::gregorianMonthLengths($gy);
        $gm = 1;
        while ($gm <= 12 && $gd > $monthLengths[$gm - 1]) {
            $gd -= $monthLengths[$gm - 1];
            $gm++;
        }
        return new ConversionResult($jy, $jm, $jd, $gy, $gm, $gd, 'to_gregorian');
    }

    /**
     * Return the per-month length array for the given Gregorian year,
     * taking leap-year rules into account. Index 0 = January.
     *
     * @param int $gy Gregorian year.
     *
     * @return array<int,int>
     */
    private static function gregorianMonthLengths(int $gy): array
    {
        $isLeap = ($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0);
        return [
            31,
            $isLeap ? 29 : 28,
            31,
            30,
            31,
            30,
            31,
            31,
            30,
            31,
            30,
            31,
        ];
    }
}
