<?php

declare(strict_types=1);

/**
 * Dispatched after a date has been validated. Carries the input
 * triple and the resulting validity flag, the typed reason for
 * invalidity (when applicable) and the maximum allowed day when
 * the failure was a day overflow.
 */

namespace Jalali\Event;

use Jalali\Event\AbstractEvent;
use Jalali\Validator\InvalidReason;

final class DateValidatedEvent extends AbstractEvent
{
    /**
     * @param int                  $year   Year supplied to the validator.
     * @param int                  $month  Month supplied to the validator.
     * @param int                  $day    Day supplied to the validator.
     * @param bool                 $valid  Whether the date is valid.
     * @param InvalidReason|null   $reason Reason for invalidity, or null when valid.
     * @param int|null             $maxDay Maximum allowed day, when applicable.
     */
    public function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly int $day,
        public readonly bool $valid,
        public readonly ?InvalidReason $reason = null,
        public readonly ?int $maxDay = null,
    ) {
    }
}
