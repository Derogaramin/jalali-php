<?php

declare(strict_types=1);

/**
 * Controller responsible for converting dates between the Gregorian
 * and Solar Hijri calendars.
 *
 * The controller wraps the underlying converter with event
 * dispatching so callers get a single, observable entry point.
 */

namespace Jalali\Controllers;

use Jalali\Converter\ConversionResult;
use Jalali\Converter\ConverterInterface;
use Jalali\Event\DateConvertedEvent;
use Jalali\Event\EventDispatcherInterface;

final readonly class ConversionController
{
    public function __construct(
        private ConverterInterface $converter,
        private EventDispatcherInterface $dispatcher,
    ) {
    }

    /**
     * Convert a Gregorian date to its Jalali equivalent.
     *
     * @param int $gy Gregorian year.
     * @param int $gm Gregorian month.
     * @param int $gd Gregorian day.
     *
     * @return ConversionResult
     */
    public function gregorianToJalali(int $gy, int $gm, int $gd): ConversionResult
    {
        $result = $this->converter->gregorianToJalali($gy, $gm, $gd);
        $this->dispatcher->dispatch(new DateConvertedEvent(
            $gy, $gm, $gd,
            $result->targetYear, $result->targetMonth, $result->targetDay,
            'to_jalali',
        ));
        return $result;
    }

    /**
     * Convert a Jalali date to its Gregorian equivalent.
     *
     * @param int $jy Jalali year.
     * @param int $jm Jalali month.
     * @param int $jd Jalali day.
     *
     * @return ConversionResult
     */
    public function jalaliToGregorian(int $jy, int $jm, int $jd): ConversionResult
    {
        $result = $this->converter->jalaliToGregorian($jy, $jm, $jd);
        $this->dispatcher->dispatch(new DateConvertedEvent(
            $jy, $jm, $jd,
            $result->targetYear, $result->targetMonth, $result->targetDay,
            'to_gregorian',
        ));
        return $result;
    }
}
