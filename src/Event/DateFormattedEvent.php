<?php

declare(strict_types=1);

/**
 * Dispatched after a date has been formatted into a string. The event
 * exposes the format template, the timestamp, the timezone that was
 * active during formatting, the digit-style flag and the produced
 * output. Listeners can use it to log formatted strings, cache them,
 * or post-process the output (e.g. inject markup around specific
 * tokens).
 */

namespace Jalali\Event;

use Jalali\Event\AbstractEvent;

final class DateFormattedEvent extends AbstractEvent
{
    /**
     * @param string $format       Format template supplied to the formatter.
     * @param int    $timestamp    Unix timestamp that was formatted.
     * @param string $timezoneName Name of the active timezone.
     * @param bool   $persianDigits Whether the output uses Persian digits.
     * @param string $output       Rendered string produced by the formatter.
     */
    public function __construct(
        public readonly string $format,
        public readonly int $timestamp,
        public readonly string $timezoneName,
        public readonly bool $persianDigits,
        public string $output,
    ) {
    }
}
