<?php

declare(strict_types=1);

/**
 * Controller responsible for translating a Unix timestamp into a
 * {@see JalaliDateModel} ready to be rendered by a view.
 *
 * The controller is the orchestration layer of the MVC triad: it
 * depends on the converter to produce the calendar parts, builds
 * the model, and dispatches a {@see DateDecomposedEvent} through
 * the event dispatcher so listeners can react.
 */

namespace Jalali\Controllers;

use Jalali\Calendar\LeapYearChecker;
use Jalali\Converter\ConverterInterface;
use Jalali\Event\DateConvertedEvent;
use Jalali\Event\EventDispatcherInterface;
use Jalali\Models\JalaliDateModel;

final readonly class DateController
{
    public function __construct(
        private ConverterInterface $converter,
        private EventDispatcherInterface $dispatcher,
    ) {
    }

    /**
     * Decompose a Unix timestamp into a JalaliDateModel.
     *
     * @param int                      $timestamp Unix timestamp.
     * @param \DateTimeZone|string|null $timezone  Timezone used for decomposition.
     *
     * @return JalaliDateModel
     */
    public function fromTimestamp(int $timestamp, \DateTimeZone|string|null $timezone = null): JalaliDateModel
    {
        $previousTz = \date_default_timezone_get();
        // When $timezone is null, default to Asia/Tehran (matching the
        // original jdf library). 'local' keeps PHP's current default.
        if ($timezone === null) {
            \date_default_timezone_set('Asia/Tehran');
        } elseif ($timezone instanceof \DateTimeZone) {
            \date_default_timezone_set($timezone->getName());
        } elseif ($timezone !== 'local') {
            \date_default_timezone_set($timezone === '' ? 'Asia/Tehran' : $timezone);
        }
        try {
            $parts = \explode('_', \date('H_i_j_n_O_P_s_w_Y', $timestamp));
            [$hour, $minute, $gDay, $gMonth, $offset, $tzAbbr, $second, $wday, $gYear] = $parts;
            $conversion = $this->converter->gregorianToJalali((int) $gYear, (int) $gMonth, (int) $gDay);
            $jYear = $conversion->targetYear;
            $jMonth = $conversion->targetMonth;
            $jDay = $conversion->targetDay;

            $doy = ($jMonth < 7) ? ($jMonth - 1) * 31 + $jDay - 1 : ($jMonth - 7) * 30 + $jDay + 185;
            $jalaliWday = ((int) $wday === 6) ? 0 : (int) $wday + 1;

            $this->dispatcher->dispatch(new DateConvertedEvent(
                (int) $gYear, (int) $gMonth, (int) $gDay,
                $jYear, $jMonth, $jDay,
                'to_jalali',
            ));

            return new JalaliDateModel(
                timestamp: $timestamp,
                year: $jYear,
                month: $jMonth,
                day: $jDay,
                hour: (int) $hour,
                minute: (int) $minute,
                second: (int) $second,
                dayOfYear: $doy,
                weekday: $jalaliWday,
                isLeap: LeapYearChecker::isLeap($jYear),
                timezoneName: \date_default_timezone_get(),
                offset: (string) $offset,
                tzAbbr: (string) $tzAbbr,
            );
        } finally {
            \date_default_timezone_set($previousTz);
        }
    }
}
