<?php

declare(strict_types=1);

/**
 * Contract for calendar converters.
 *
 * Implementations translate a (year, month, day) triplet between the
 * Gregorian and Solar Hijri calendars. The interface is intentionally
 * minimal: callers that need extra context (timezone, formatted output)
 * compose the converter with other services.
 */

namespace Jalali\Converter;

interface ConverterInterface
{
    /**
     * Convert a Gregorian date to its Solar Hijri equivalent.
     *
     * @param int $gy Gregorian year.
     * @param int $gm Gregorian month (1..12).
     * @param int $gd Gregorian day.
     *
     * @return ConversionResult
     *
     * @throws \Jalali\Exception\ConversionException When the input cannot be
     *         converted to a valid Jalali date.
     */
    public function gregorianToJalali(int $gy, int $gm, int $gd): ConversionResult;

    /**
     * Convert a Solar Hijri date to its Gregorian equivalent.
     *
     * @param int $jy Jalali year.
     * @param int $jm Jalali month (1..12).
     * @param int $jd Jalali day.
     *
     * @return ConversionResult
     *
     * @throws \Jalali\Exception\ConversionException When the input cannot be
     *         converted to a valid Gregorian date.
     */
    public function jalaliToGregorian(int $jy, int $jm, int $jd): ConversionResult;
}
